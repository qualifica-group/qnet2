<?php

declare(strict_types=1);

namespace App\Services\PurchaseRequests;

use App\Enums\PurchaseRequestLineStatus;
use App\Models\PurchaseRequest;
use App\Models\PurchaseRequestLine;
use App\Models\PurchaseRequestLineStatusLabel;
use App\Models\User;
use Closure;
use Illuminate\Support\Str;
use PhpOffice\PhpWord\Element\Section;
use PhpOffice\PhpWord\IOFactory;
use PhpOffice\PhpWord\PhpWord;
use PhpOffice\PhpWord\Settings;

/**
 * The fixed printout of a purchase request (spec 0441, D-1): header, the
 * fields the actor may see, every line, totals and the filled-in texts, as a
 * `.docx` built in code (no configurable layout). Labels follow the app locale.
 */
final class PurchaseRequestDocxBuilder
{
    private const string FONT = 'Arial';

    private const int BODY_SIZE = 9;

    private const int TABLE_SIZE = 8;

    private const string HEADER_FILL = 'E7E9EE';

    private const string BORDER_COLOR = 'A0A4AB';

    /** Line table columns: translation key => width in twips. */
    private const array LINE_COLUMNS = [
        'position' => 400, 'description' => 2300, 'supplier' => 1500, 'unit' => 500, 'quantity' => 700,
        'unit_price' => 900, 'vat' => 550, 'taxable' => 950, 'total' => 950, 'status' => 1000, 'order' => 850,
    ];

    /** Long texts printed only when filled in, in this order. */
    private const array TEXT_FIELDS = ['notes', 'delivery_terms', 'procurement_plan', 'technical_requirements', 'special_conditions'];

    /** @var array<string, string> */
    private array $lineStatusNames = [];

    /**
     * @param  array<int, string>  $visibleFields  header fields the actor may see (D-6)
     */
    public function build(PurchaseRequest $request, array $visibleFields, User $actor): string
    {
        $phpWord = new PhpWord;
        $phpWord->setDefaultFontName(self::FONT);
        $phpWord->setDefaultFontSize(self::BODY_SIZE);
        $section = $phpWord->addSection(['marginTop' => 850, 'marginBottom' => 850, 'marginLeft' => 700, 'marginRight' => 700]);
        $this->lineStatusNames = PurchaseRequestLineStatusLabel::query()->pluck('name', 'system_key')->all();

        // Step 1: title and the header fields the actor may see
        $this->title($section, $request, $visibleFields);
        $this->headerFields($section, $request, $visibleFields);

        // Step 2: every line, then the totals
        $this->lines($section, $request);
        $this->totals($section, $request);

        // Step 3: the long texts, then who printed it and when
        $this->texts($section, $request, $visibleFields);
        $section->addFooter()->addText($this->label('printed', ['date' => now()->format($this->dateTimeFormat()), 'user' => $actor->name]), ['size' => 7, 'color' => '666666']);

        return $this->toBinary($phpWord);
    }

    /**
     * @param  array<int, string>  $visibleFields
     */
    private function title(Section $section, PurchaseRequest $request, array $visibleFields): void
    {
        $section->addText($this->label('title', ['id' => $request->id]), ['size' => 14, 'bold' => true], ['spaceAfter' => 60]);

        $facts = [$this->label('status').': '.$this->label("statuses.{$request->status->value}")];

        if (in_array('requested_at', $visibleFields, true)) {
            array_unshift($facts, $this->label('requested_at').': '.$request->requested_at->format($this->dateFormat()));
        }

        if (in_array('company_id', $visibleFields, true)) {
            array_unshift($facts, (string) $request->company->denomination);
        }

        $section->addText(implode('  |  ', $facts), ['size' => self::BODY_SIZE], ['spaceAfter' => 200]);
    }

    /**
     * @param  array<int, string>  $visibleFields
     */
    private function headerFields(Section $section, PurchaseRequest $request, array $visibleFields): void
    {
        $rows = array_filter(
            $this->headerValues($request),
            static fn (string $field): bool => in_array($field, $visibleFields, true),
            ARRAY_FILTER_USE_KEY,
        );
        $table = $section->addTable(['borderSize' => 4, 'borderColor' => self::BORDER_COLOR, 'cellMargin' => 60]);

        foreach ($rows as $field => $value) {
            $table->addRow();
            $table->addCell(2600, ['bgColor' => self::HEADER_FILL])->addText($this->label("fields.{$field}"), ['bold' => true]);
            $table->addCell(7800)->addText($value() ?? '-');
        }

        $section->addTextBreak();
    }

    /**
     * Header field => its printed value, keyed by the field-permission name.
     *
     * @return array<string, Closure(): ?string>
     */
    private function headerValues(PurchaseRequest $request): array
    {
        return [
            'subject' => static fn (): string => $request->subject,
            'purchase_request_priority_id' => static fn (): string => $request->purchaseRequestPriority->name,
            'requester_id' => static fn (): ?string => $request->requester?->name,
            'function_manager_id' => static fn (): ?string => $request->functionManager?->name,
            'business_function_id' => static fn (): ?string => $request->businessFunction?->name,
            'customer_id' => static fn (): ?string => $request->customer?->name,
            'work_order_id' => static fn (): ?string => $request->workOrder === null ? null : trim("{$request->workOrder->code} - {$request->workOrder->title}", ' -'),
            'company_site_id' => static fn (): ?string => $request->companySite?->name,
            'operational_site_id' => static fn (): string => $request->operationalSiteLabel(),
        ];
    }

    private function lines(Section $section, PurchaseRequest $request): void
    {
        $section->addText($this->label('lines'), ['size' => 11, 'bold' => true], ['spaceAfter' => 80]);
        $table = $section->addTable(['borderSize' => 4, 'borderColor' => self::BORDER_COLOR, 'cellMargin' => 40]);
        $table->addRow(null, ['tblHeader' => true]);

        foreach (self::LINE_COLUMNS as $key => $width) {
            $table->addCell($width, ['bgColor' => self::HEADER_FILL])->addText($this->label("columns.{$key}"), ['size' => self::TABLE_SIZE, 'bold' => true]);
        }

        foreach ($request->lines as $line) {
            $table->addRow(null, ['cantSplit' => true]);

            foreach ($this->lineCells($line) as $key => [$value, $alignRight]) {
                $table->addCell(self::LINE_COLUMNS[$key])->addText($value, ['size' => self::TABLE_SIZE], $alignRight ? ['alignment' => 'right'] : []);
            }
        }

        $section->addTextBreak();
    }

    /**
     * @return array<string, array{0: string, 1: bool}> column => [text, right aligned]
     */
    private function lineCells(PurchaseRequestLine $line): array
    {
        $description = collect([$line->product?->name, $line->description])->filter()->unique()->implode(' - ');

        return [
            'position' => [(string) $line->position, true],
            'description' => [$description, false],
            'supplier' => [$line->supplier?->name ?? '-', false],
            'unit' => [$line->unitOfMeasure?->symbol ?? $line->unitOfMeasure?->name ?? '-', false],
            'quantity' => [$this->number($line->quantity, 3, trimZeros: true), true],
            'unit_price' => [$this->number($line->unit_price, 2), true],
            'vat' => [$line->vatRate === null ? '-' : $this->number($line->vatRate->rate, 2, trimZeros: true).'%', true],
            'taxable' => [$this->number($line->taxable_amount, 2), true],
            'total' => [$this->number($line->total_amount, 2), true],
            'status' => [$this->lineStatusName($line->status), false],
            'order' => [$line->purchaseOrderReference()['code'] ?? '-', false],
        ];
    }

    private function totals(Section $section, PurchaseRequest $request): void
    {
        $table = $section->addTable(['alignment' => 'right', 'borderSize' => 4, 'borderColor' => self::BORDER_COLOR, 'cellMargin' => 60]);

        foreach (['taxable_total' => false, 'vat_total' => false, 'grand_total' => true] as $field => $bold) {
            $table->addRow();
            $table->addCell(2200, ['bgColor' => self::HEADER_FILL])->addText($this->label("totals.{$field}"), ['bold' => true]);
            $table->addCell(1600)->addText($this->number($request->{$field}, 2), ['bold' => $bold], ['alignment' => 'right']);
        }

        $section->addTextBreak();
    }

    /**
     * @param  array<int, string>  $visibleFields
     */
    private function texts(Section $section, PurchaseRequest $request, array $visibleFields): void
    {
        foreach (self::TEXT_FIELDS as $field) {
            $text = trim((string) $request->{$field});

            if ($text === '' || ! in_array($field, $visibleFields, true)) {
                continue;
            }

            $section->addText($this->label("fields.{$field}"), ['bold' => true], ['spaceBefore' => 120, 'spaceAfter' => 40]);

            foreach (preg_split('/\R/', $text) ?: [] as $paragraph) {
                $section->addText($paragraph);
            }
        }
    }

    private function lineStatusName(PurchaseRequestLineStatus $status): string
    {
        return $this->lineStatusNames[$status->value] ?? $status->label();
    }

    private function number(mixed $value, int $decimals, bool $trimZeros = false): string
    {
        if ($value === null || $value === '') {
            return '-';
        }

        [$decimalPoint, $thousands] = app()->getLocale() === 'it' ? [',', '.'] : ['.', ','];
        $formatted = number_format((float) $value, $decimals, $decimalPoint, $thousands);

        return $trimZeros && str_contains($formatted, $decimalPoint) ? rtrim(rtrim($formatted, '0'), $decimalPoint) : $formatted;
    }

    private function dateFormat(): string
    {
        return app()->getLocale() === 'it' ? 'd/m/Y' : 'Y-m-d';
    }

    private function dateTimeFormat(): string
    {
        return $this->dateFormat().' H:i';
    }

    /**
     * @param  array<string, mixed>  $replace
     */
    private function label(string $key, array $replace = []): string
    {
        return (string) __("purchase_request_pdf.{$key}", $replace);
    }

    private function toBinary(PhpWord $phpWord): string
    {
        // Every run here is literal text: without escaping a "Rossi & Figli" breaks document.xml.
        Settings::setOutputEscapingEnabled(true);
        $path = sys_get_temp_dir().'/'.Str::uuid()->toString().'.docx';
        IOFactory::createWriter($phpWord, 'Word2007')->save($path);

        try {
            return (string) file_get_contents($path);
        } finally {
            @unlink($path);
        }
    }
}
