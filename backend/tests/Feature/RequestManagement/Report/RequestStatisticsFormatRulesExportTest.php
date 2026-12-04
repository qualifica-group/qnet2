<?php

declare(strict_types=1);

use App\Enums\ExportFormat;
use App\Enums\ReportFormatColor;
use App\Enums\WorkflowStatusGroup;
use App\Jobs\GenerateRequestManagementReportJob;
use App\Models\BusinessFunction;
use App\Models\ExportRun;
use App\Models\Note;
use App\Models\Opportunity;
use App\Models\OpportunityProductLine;
use App\Models\ProductCategory;
use App\Models\Quote;
use App\Models\QuoteWorkflowStatus;
use App\Models\User;
use App\Services\RequestManagement\Report\ReportFormatRuleSet;
use App\Services\RequestManagement\Report\RequestManagementReportGenerator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use Spatie\Permission\Models\Permission;

// Spec 0453 AC-007: the conditional formatting colors of the Excel file, in
// both layouts; TOTALE and empty cells stay plain, the CSV is unchanged.

uses(RefreshDatabase::class);

beforeEach(function (): void {
    Storage::fake('local');
    Permission::findOrCreate('request-statistics.view');
    Permission::findOrCreate('request-management.viewAll');
    $this->actor = User::factory()->create();
    $this->actor->givePermissionTo(['request-statistics.view', 'request-management.viewAll']);

    $this->quoteWithCalls = function (ProductCategory $category, int $operatorId, int $calls): void {
        $opportunity = Opportunity::factory()->create();
        OpportunityProductLine::factory()->create([
            'opportunity_id' => $opportunity->id,
            'business_function_id' => BusinessFunction::factory()->create()->id,
            'product_category_id' => $category->id,
        ]);
        $status = QuoteWorkflowStatus::factory()->global()->create(['system_key' => null, 'group' => WorkflowStatusGroup::Open]);
        $quote = Quote::factory()->create(['opportunity_id' => $opportunity->id, 'quote_workflow_status_id' => $status->id]);
        $quote->forceFill(['operator_id' => $operatorId])->save();

        for ($i = 0; $i < $calls; $i++) {
            Note::factory()->create(['notable_type' => 'opportunity', 'notable_id' => $opportunity->id, 'created_at' => now(), 'user_id' => $operatorId])
                ->forceFill(['quote_id' => $quote->id])->save();
        }
    };

    $this->generate = function (ExportFormat $format, array $state): string {
        $run = ExportRun::factory()->create([
            'user_id' => $this->actor->id,
            'resource' => 'request-management-report',
            'format' => $format,
            'state' => [
                'date_from' => now()->subDay()->toDateString(),
                'date_to' => now()->addDay()->toDateString(),
                'locale' => 'it',
                'row_mode' => 'all',
                ...$state,
            ],
        ]);
        (new GenerateRequestManagementReportJob($run->id))->handle(app(RequestManagementReportGenerator::class));

        return Storage::disk('local')->path($run->fresh()->file_path);
    };

    // Label of the first cell => [header => fill RGB or null], every data row.
    $this->fills = function (string $path): array {
        $sheet = IOFactory::load($path)->getActiveSheet();
        $rows = $sheet->toArray(null, false, false, false);
        $headers = $rows[0];
        $labelColumn = $headers[0] === 'Categoria' ? 1 : 0;
        $result = [];

        foreach (array_slice($rows, 1, null, true) as $index => $row) {
            foreach ($headers as $column => $header) {
                $style = $sheet->getCell([$column + 1, $index + 1])->getStyle();
                $result[$row[$labelColumn]][$header] = $style->getFill()->getFillType() === Fill::FILL_SOLID
                    ? $style->getFill()->getStartColor()->getRGB()
                    : null;
            }
        }

        return $result;
    };

    $this->gol = ProductCategory::factory()->reportable()->create(['name' => 'GOL', 'report_columns' => ['telefonate']]);
    $this->apl = ProductCategory::factory()->reportable()->create(['name' => 'APL', 'report_columns' => ['telefonate', 'richiami']]);
    $this->ada = User::factory()->create(['name' => 'Ada Rossi']);
    $this->zoe = User::factory()->create(['name' => 'Zoe Bianchi']);
    ($this->quoteWithCalls)($this->gol, $this->ada->id, 6);
    ($this->quoteWithCalls)($this->gol, $this->zoe->id, 1);
    ($this->quoteWithCalls)($this->apl, $this->ada->id, 6);

    app(ReportFormatRuleSet::class)->replace([
        ['column_key' => 'telefonate', 'operator' => 'gt', 'value' => 5, 'value_to' => null, 'color' => 'red', 'category_keys' => [(string) $this->gol->id]],
        ['column_key' => 'telefonate', 'operator' => 'lte', 'value' => 1, 'value_to' => null, 'color' => 'yellow', 'category_keys' => []],
    ]);
    $this->state = ['category_keys' => [(string) $this->apl->id, (string) $this->gol->id]];
});

it('AC-007: the per-category file colors the matching operator cells, never TOTALE or an empty cell', function (): void {
    $fills = ($this->fills)(($this->generate)(ExportFormat::Xlsx, $this->state));
    $calls = __('request-management-report.headers.telefonate');
    $callbacks = __('request-management-report.headers.richiami');

    // Rows are keyed by GA2 label: the GOL rows come last and win for a repeated name.
    expect($fills['Ada Rossi'][$calls])->toBe(ReportFormatColor::Red->fill())
        ->and($fills['Zoe Bianchi'][$calls])->toBe(ReportFormatColor::Yellow->fill())
        ->and($fills['Ada Rossi'][$callbacks])->toBeNull() // not configured for GOL: empty
        ->and($fills['Ada Rossi']['GA2'])->toBeNull()
        ->and($fills['TOTALE'][$calls])->toBeNull();
});

it('AC-007: the per-person file colors each category column with its own rules', function (): void {
    $fills = ($this->fills)(($this->generate)(ExportFormat::Xlsx, [...$this->state, 'layout' => 'person']));
    $calls = __('request-management-report.headers.telefonate');

    expect($fills['Ada Rossi']["GOL - {$calls}"])->toBe(ReportFormatColor::Red->fill())
        // The GOL-only rule does not reach APL: 6 calls there stay plain.
        ->and($fills['Ada Rossi']["APL - {$calls}"])->toBeNull()
        // Zoe has no APL request: the cell reads 0 and takes the all-categories rule.
        ->and($fills['Zoe Bianchi']["APL - {$calls}"])->toBe(ReportFormatColor::Yellow->fill())
        ->and($fills['Zoe Bianchi']["GOL - {$calls}"])->toBe(ReportFormatColor::Yellow->fill())
        ->and($fills['TOTALE']["GOL - {$calls}"])->toBeNull();
});

it('AC-007: the CSV file is the same with or without rules', function (): void {
    $withRules = file_get_contents(($this->generate)(ExportFormat::Csv, $this->state));
    app(ReportFormatRuleSet::class)->replace([]);
    $withoutRules = file_get_contents(($this->generate)(ExportFormat::Csv, $this->state));

    expect($withRules)->toBe($withoutRules);
});
