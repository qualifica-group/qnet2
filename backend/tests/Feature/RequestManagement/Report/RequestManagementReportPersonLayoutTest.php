<?php

use App\Enums\ExportFormat;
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
use App\Services\RequestManagement\Report\RequestManagementReportGenerator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Permission;

// The "per persona" report file (user request 2026-12-04): one row per GA2,
// one column per category x configured indicator, the same numbers as the
// per-category file. Fixtures are local closures, never global functions, so
// the file runs alone in a parallel worker.

uses(RefreshDatabase::class);

beforeEach(function () {
    Storage::fake('local');
    Permission::findOrCreate('request-statistics.view');
    Permission::findOrCreate('request-management.viewAll');

    $this->actor = User::factory()->create();
    $this->actor->givePermissionTo(['request-statistics.view', 'request-management.viewAll']);

    // A quote out of the initial workflow status, so its GA2's notes count as phone calls.
    $this->quoteWithCalls = function (ProductCategory $category, ?int $operatorId, int $calls): Quote {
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
            Note::factory()->create([
                'notable_type' => 'opportunity',
                'notable_id' => $opportunity->id,
                'created_at' => now(),
                ...($operatorId !== null ? ['user_id' => $operatorId] : []),
            ])->forceFill(['quote_id' => $quote->id])->save();
        }

        return $quote;
    };

    $this->generate = function (array $state): array {
        $run = ExportRun::factory()->create([
            'user_id' => $this->actor->id,
            'resource' => 'request-management-report',
            'format' => ExportFormat::Csv,
            'state' => [
                'date_from' => now()->subDay()->toDateString(),
                'date_to' => now()->addDay()->toDateString(),
                'locale' => 'it',
                'row_mode' => 'all',
                ...$state,
            ],
        ]);
        (new GenerateRequestManagementReportJob($run->id))->handle(app(RequestManagementReportGenerator::class));

        $lines = array_filter(explode("\n", trim(Storage::disk('local')->get($run->fresh()->file_path), "\xEF\xBB\xBF\n")));

        return array_map(static fn (string $line): array => str_getcsv($line, ',', '"', ''), array_values($lines));
    };
});

it('writes one row per person and a column per category and indicator, TOTALE last', function () {
    $apl = ProductCategory::factory()->reportable()->create(['name' => 'APL']);
    $apprenticeship = ProductCategory::factory()->reportable()->create(['name' => 'Apprendistato']);
    $zoe = User::factory()->create(['name' => 'Zoe Bianchi']);
    $ada = User::factory()->create(['name' => 'Ada Rossi']);
    ($this->quoteWithCalls)($apl, $zoe->id, 2);
    ($this->quoteWithCalls)($apl, $ada->id, 1);
    ($this->quoteWithCalls)($apprenticeship, $ada->id, 3);

    $rows = ($this->generate)(['category_keys' => [(string) $apl->id, (string) $apprenticeship->id], 'layout' => 'person']);

    $header = $rows[0];
    $aplCalls = array_search('APL - N. Telefonate Effettuate', $header, true);
    $apprenticeshipCalls = array_search('Apprendistato - N. Telefonate Effettuate', $header, true);
    $byPerson = array_column(array_slice($rows, 1), null, 0);

    expect($header[0])->toBe('GA2')
        ->and($aplCalls)->toBeInt()
        ->and($apprenticeshipCalls)->toBeGreaterThan($aplCalls)
        ->and(array_column(array_slice($rows, 1), 0))->toBe(['Ada Rossi', 'Zoe Bianchi', 'TOTALE'])
        ->and($byPerson['Ada Rossi'][$aplCalls])->toBe('1')
        ->and($byPerson['Ada Rossi'][$apprenticeshipCalls])->toBe('3')
        // No request of Zoe in Apprendistato: the cell reads 0, as on the page.
        ->and($byPerson['Zoe Bianchi'][$apprenticeshipCalls])->toBe('0')
        ->and($byPerson['TOTALE'][$aplCalls])->toBe('3')
        ->and($byPerson['TOTALE'][$apprenticeshipCalls])->toBe('3');
});

it('heads a subcategory after its parent category: APL - Orientamento specialistico', function () {
    $apl = ProductCategory::factory()->reportable()->create(['name' => 'APL']);
    $orientation = ProductCategory::factory()->childOf($apl)->create(['name' => 'Orientamento specialistico']);
    $ada = User::factory()->create(['name' => 'Ada Rossi']);
    ($this->quoteWithCalls)($orientation, $ada->id, 2);

    $rows = ($this->generate)(['category_keys' => [(string) $orientation->id], 'layout' => 'person']);
    $calls = array_search('APL - Orientamento specialistico - N. Telefonate Effettuate', $rows[0], true);

    expect($calls)->toBeInt()
        ->and($rows[1][0])->toBe('Ada Rossi')
        ->and($rows[1][$calls])->toBe('2');
});

it('names every category after its parents, even one left out of the report, never repeating a name', function () {
    $apl = ProductCategory::factory()->create(['name' => 'APL']);
    $orientation = ProductCategory::factory()->childOf($apl)->reportable()->create(['name' => 'Orientamento specialistico']);
    $campania = ProductCategory::factory()->childOf($orientation)->create(['name' => 'Orientamento specialistico - Campania']);
    ($this->quoteWithCalls)($campania, null, 0);

    $categories = $this->actingAs($this->actor)->getJson('/api/request-management/report/categories')->assertOk()->json('data.categories');

    expect(array_column($categories, 'path_label', 'label'))->toBe([
        'Orientamento specialistico' => 'APL - Orientamento specialistico',
        'Orientamento specialistico - Campania' => 'APL - Orientamento specialistico - Campania',
    ]);
});

it('follows row_mode: operators only drops TOTALE, Non assegnato stays after the named people', function () {
    $apl = ProductCategory::factory()->reportable()->create(['name' => 'APL']);
    $ada = User::factory()->create(['name' => 'Ada Rossi']);
    ($this->quoteWithCalls)($apl, $ada->id, 1);
    ($this->quoteWithCalls)($apl, null, 0)->forceFill(['next_callback_at' => now()])->save();

    $rows = ($this->generate)(['category_keys' => [(string) $apl->id], 'row_mode' => 'operators_only', 'layout' => 'person']);

    expect(array_column(array_slice($rows, 1), 0))->toBe(['Ada Rossi', 'Non assegnato']);
});

it('keeps the per-category file when the run has no layout', function () {
    $apl = ProductCategory::factory()->reportable()->create(['name' => 'APL']);

    $rows = ($this->generate)(['category_keys' => [(string) $apl->id]]);

    expect(array_slice($rows[0], 0, 2))->toBe(['Categoria', 'GA2'])
        ->and($rows[1][0])->toBe('APL');
});

it('freezes the person layout on the run and names the file after it', function () {
    Bus::fake();
    $apl = ProductCategory::factory()->reportable()->create(['name' => 'APL']);

    $this->actingAs($this->actor)->postJson('/api/request-management/report', [
        'date_from' => '2026-09-01',
        'date_to' => '2026-09-30',
        'category_keys' => [(string) $apl->id],
        'row_mode' => 'all',
        'format' => 'xlsx',
        'layout' => 'person',
    ])->assertCreated();

    $run = ExportRun::query()->latest('id')->firstOrFail();
    expect($run->state['layout'])->toBe('person')
        ->and($run->original_filename)->toBe('request-management-report-by-person-2026-09-01_2026-09-30.xlsx');
});

it('freezes no layout for the per-category file', function () {
    Bus::fake();
    $apl = ProductCategory::factory()->reportable()->create(['name' => 'APL']);

    $this->actingAs($this->actor)->postJson('/api/request-management/report', [
        'category_keys' => [(string) $apl->id],
        'row_mode' => 'all',
        'format' => 'csv',
        'layout' => 'category',
    ])->assertCreated();

    expect(ExportRun::query()->latest('id')->firstOrFail()->state)->not->toHaveKey('layout');
});

it('422s on an unknown layout', function () {
    $apl = ProductCategory::factory()->reportable()->create(['name' => 'APL']);

    $this->actingAs($this->actor)->postJson('/api/request-management/report', [
        'category_keys' => [(string) $apl->id],
        'row_mode' => 'all',
        'format' => 'csv',
        'layout' => 'by-site',
    ])->assertUnprocessable()->assertJsonValidationErrors('layout');
});
