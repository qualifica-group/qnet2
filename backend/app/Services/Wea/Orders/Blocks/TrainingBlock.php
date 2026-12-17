<?php

declare(strict_types=1);

namespace App\Services\Wea\Orders\Blocks;

use App\Models\WorkOrder;
use App\Services\Wea\Orders\OrderDecimal;
use App\Services\Wea\Support\LegacyFormat;
use Illuminate\Support\Collection;
use Integrations\Formalab\Models\FormalabClass;
use Integrations\Formalab\Models\FormalabWorkOrderLink;
use Integrations\Formalab\Support\FormalabField;

/**
 * The 31 keys of `filter_service=16` (Formazione GOL), legacy `buildSelectColumns` L1372-1403
 * (spec 0464): the `orderformaziones` columns come from the commessa's `gol_*` attributes, the
 * `classi` ones from the Formalab class of its edition, with the attribute as fallback (the
 * attributes are the copy of the class that the sync wrote). The money figures of the row
 * (`totale_ricavi`, `totale_costi`, `mol_effettivo`) are the estimated ones, already computed.
 */
final class TrainingBlock implements ServiceBlock
{
    private const string EDITION = 'gol_corso';

    /** Amounts typed as text in the legacy `orderformaziones`, written without trailing zeros. */
    private const int TEXT_AMOUNT_SCALE = 10;

    /**
     * @param  Collection<int, WorkOrder>  $workOrders
     * @param  array<int, array<string, mixed>>  $commonRows
     * @return array<int, array<string, mixed>>
     */
    public function rows(Collection $workOrders, array $commonRows): array
    {
        $links = FormalabWorkOrderLink::query()->whereIn('work_order_id', $workOrders->modelKeys())->pluck('edition_id', 'work_order_id');
        $editionIds = [];

        foreach ($workOrders as $workOrder) {
            $editionIds[$workOrder->id] = $this->editionId($workOrder->attribute_values, $links->get($workOrder->id));
        }

        $classes = FormalabClass::query()->whereIn('edition_id', array_filter($editionIds))->get()->keyBy('edition_id');
        $rows = [];

        foreach ($workOrders as $workOrder) {
            $edition = $editionIds[$workOrder->id];
            $class = $edition === null ? null : $classes->get($edition);
            $rows[$workOrder->id] = $this->row($workOrder->attribute_values ?? [], $edition, $class, $commonRows[$workOrder->id]);
        }

        return $rows;
    }

    /**
     * @param  array<string, mixed>  $values  `gol_*` attributes of the commessa
     * @param  array<string, mixed>  $common  the commessa's common keys
     * @return array<string, mixed>
     */
    private function row(array $values, ?int $edition, ?FormalabClass $class, array $common): array
    {
        $advance = $this->decimal($values['gol_importo_anticipo'] ?? null);
        $balance = $this->decimal($values['gol_importo_saldo'] ?? null);
        $received = $this->decimal($values['gol_totale_ricevuto_regione'] ?? null);
        $residual = $this->decimal($values['gol_euro_residuo_effettivo'] ?? null);
        $hourly = $this->decimal($values['gol_euro_ora_docenti'] ?? null);
        $collected = OrderDecimal::add($advance ?? '0', $balance ?? '0');

        return [
            'edition_id' => $edition,
            'importo_anticipo' => $this->plain($advance),
            'importo_saldo' => $this->plain($balance),
            'euro_residuo_effettivo' => $this->plain($residual),
            'numero_discenti' => $this->integerText($values['gol_num_discenti'] ?? null),
            'euro_ora_docenti' => $hourly === null ? null : (float) $hourly,
            'codice' => $class?->code,
            'classe_title' => $class?->title,
            'start_dt' => $this->date($class, FormalabField::StartDate, $values),
            'end_dt' => $this->date($class, FormalabField::EndDate, $values),
            'total_hours' => $class?->total_hours ?? $this->integer($values[$this->code(FormalabField::TotalHours)] ?? null),
            'data_esame' => $this->date($class, FormalabField::ExamDate, $values),
            'anticipo_id_richiesta' => $this->text($values['gol_anticipo_id_richiesta'] ?? null),
            'anticipo_data_richiesta' => LegacyFormat::date($this->text($values['gol_anticipo_data_richiesta'] ?? null), LegacyFormat::DATE_YMD),
            'anticipo_euro_da_decreto' => $this->plain($this->decimal($values['gol_anticipo_euro_da_decreto'] ?? null)),
            'saldo_id_richiesta' => $this->text($values['gol_saldo_id_richiesta'] ?? null),
            'saldo_data_richiesta' => LegacyFormat::date($this->text($values['gol_saldo_data_richiesta'] ?? null), LegacyFormat::DATE_YMD),
            'saldo_euro_da_decreto' => $this->plain($this->decimal($values['gol_saldo_euro_da_decreto'] ?? null)),
            'totale_ricevuto_regione' => $received === null ? null : OrderDecimal::fixed($received, OrderDecimal::SCALE_MONEY),
            'stato_classe' => $this->text($values[$this->code(FormalabField::ClassStatus)] ?? null) ?? $class?->status,
            'stato_corso' => $this->text($values[$this->code(FormalabField::CourseStatus)] ?? null) ?? $class?->course_status,
            'anticipo_data_accredito' => $this->date($class, FormalabField::AdvanceCreditedAt, $values),
            'anticipo_num_decreto_data' => $this->text($values[$this->code(FormalabField::AdvanceDecree)] ?? null) ?? $class?->advance_decree,
            'saldo_data_accredito' => $this->date($class, FormalabField::BalanceCreditedAt, $values),
            'saldo_num_decreto_data' => $this->text($values[$this->code(FormalabField::BalanceDecree)] ?? null) ?? $class?->balance_decree,
            'totale_atteso' => (float) OrderDecimal::add($received ?? '0', $residual ?? '0'),
            'totale_ricavi' => $common['ricavi_stimati'],
            'totale_costi' => $common['costi_stimati'],
            'mol_effettivo' => $common['mol_stimato'],
            'gia_incassato' => OrderDecimal::fixed($collected, OrderDecimal::SCALE_MONEY),
            'da_incassare' => OrderDecimal::fixed(OrderDecimal::sub('0', $collected), OrderDecimal::SCALE_MONEY),
        ];
    }

    /**
     * The edition of the "class" select, else the one linked by the Formalab sync.
     *
     * @param  array<string, mixed>|null  $values
     */
    private function editionId(?array $values, mixed $linked): ?int
    {
        $chosen = $values[self::EDITION] ?? null;

        if (is_numeric($chosen) && (int) $chosen > 0) {
            return (int) $chosen;
        }

        return $linked === null ? null : (int) $linked;
    }

    /** The attribute code the Formalab sync writes a class field to. */
    private function code(FormalabField $field): string
    {
        return (string) $field->suggestedAttributeCode();
    }

    /**
     * The class date of the field as Y-m-d, else the attribute's (a class not mirrored yet).
     *
     * @param  array<string, mixed>  $values
     */
    private function date(?FormalabClass $class, FormalabField $field, array $values): ?string
    {
        $fromClass = $class === null ? null : $field->valueFrom($class);
        $own = $fromClass ?? ($values[$this->code($field)] ?? null);

        return $own === null || $own === '' ? null : LegacyFormat::date($own, LegacyFormat::DATE_YMD);
    }

    private function text(mixed $value): ?string
    {
        return $value === null || $value === '' ? null : (string) $value;
    }

    private function integer(mixed $value): ?int
    {
        return is_numeric($value) ? (int) $value : null;
    }

    private function integerText(mixed $value): ?string
    {
        return is_numeric($value) ? (string) (int) $value : null;
    }

    /** A decimal attribute as bcmath text, null when empty. */
    private function decimal(mixed $value): ?string
    {
        return is_numeric($value) ? OrderDecimal::text(is_float($value) ? $value : (string) $value) : null;
    }

    /** An amount typed as text in the legacy: "48699" when whole, "33848.08" with two decimals otherwise. */
    private function plain(?string $decimal): ?string
    {
        if ($decimal === null) {
            return null;
        }

        $text = bcadd($decimal, '0', self::TEXT_AMOUNT_SCALE);

        if (! str_contains($text, '.')) {
            return $text;
        }

        $trimmed = rtrim(rtrim($text, '0'), '.');
        $decimals = strlen(substr($trimmed, (int) strrpos($trimmed, '.') + 1));

        return str_contains($trimmed, '.') && $decimals < 2 ? bcadd($trimmed, '0', 2) : $trimmed;
    }
}
