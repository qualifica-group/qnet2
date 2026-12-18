<?php

use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\QuoteLine;
use App\Models\User;
use App\Models\WorkOrder;
use App\Models\WorkOrderCost;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use Integrations\Formalab\Exports\CourseSummary\ClassEdition;
use Integrations\Formalab\Models\FormalabClass;
use Integrations\Formalab\Models\FormalabWorkOrderLink;
use Laravel\Sanctum\Sanctum;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Spatie\Permission\Models\Permission;

uses(RefreshDatabase::class);

/*
| Spec 0456: the "Riepilogo corsi formazione" download of the Commesse grid.
*/

const CS_URL = '/api/integrations/formalab/work-orders/course-summary/export';

const CS_FIXED_HEADERS = ['Numero Commessa', 'Titolo Commessa', 'Codice Classe', 'Edizione', 'Nome Corso', 'Sede', 'Anticipo', 'Saldo'];

beforeEach(function (): void {
    Storage::fake((string) config('exports.disk'));
    formalabEnable();
    // The training branch: a root linked to Formalab, whose page offers the summary (D-8).
    $this->training = ProductCategory::factory()->create(['parent_id' => null]);
    formalabLinkCategory($this->training, null);
});

function csActor(array $abilities = ['viewAny', 'export', 'viewCosts']): User
{
    Permission::findOrCreate('work-orders.viewCosts');
    $user = workOrderUserWith($abilities);
    Sanctum::actingAs($user);

    return $user;
}

/**
 * A commessa whose revenue line sells a product of `$category` (default: the training root).
 *
 * @param  array<string, mixed>  $attributes
 */
function csWorkOrder(string $code, string $title, array $attributes = [], ?ProductCategory $category = null): WorkOrder
{
    $line = QuoteLine::factory()->create(['product_id' => Product::factory()->create(['category_id' => ($category ?? test()->training)->id])->id]);
    $workOrder = WorkOrder::factory()->create(['quote_id' => $line->quote_id, 'title' => $title, 'attribute_values' => $attributes]);
    $workOrder->quoteLines()->attach($line->id);
    $workOrder->forceFill(['code' => $code, 'title_is_manual' => true])->saveQuietly();

    return $workOrder;
}

function csLinkClass(WorkOrder $workOrder, int $editionId, string $code): void
{
    FormalabClass::query()->create([
        'id' => $editionId, 'edition_id' => $editionId, 'code' => $code, 'title' => 'Operatore dell\'infanzia',
        'label' => $code.' - Operatore dell\'infanzia', 'site_name' => 'Qualifica Group', 'site_city' => 'CAM _ Frattamaggiore', 'payload_hash' => str_repeat('0', 64),
    ]);
    FormalabWorkOrderLink::query()->create(['work_order_id' => $workOrder->id, 'edition_id' => $editionId]);
}

function csCost(WorkOrder $workOrder, Product $product, float $amount): void
{
    WorkOrderCost::factory()->create([
        'work_order_id' => $workOrder->id, 'product_id' => $product->id,
        'quantity' => 1, 'unit_price' => $amount, 'net_amount' => $amount, 'total_amount' => $amount,
    ]);
}

/** @return list<list<mixed>> the first sheet, header first */
function csSheet(TestResponse $response): array
{
    $path = tempnam(sys_get_temp_dir(), 'cs-test-');
    file_put_contents($path, $response->streamedContent());
    $rows = IOFactory::load($path)->getActiveSheet()->toArray(null, false, false);
    unlink($path);

    return $rows;
}

/** @param  array<string, mixed>  $state */
function csDownload(array $state = []): TestResponse
{
    return test()->postJson(CS_URL, ['productCategoryBranchId' => test()->training->id, ...$state], ['Accept-Language' => 'it']);
}

it('writes one row per commessa with class, advance, balance and costs per product (AC-001, AC-003)', function (): void {
    csActor();
    $workOrder = csWorkOrder('COM-12085', 'FOR_GOL_OPI_2', ['gol_importo_anticipo' => 1000.5, 'gol_importo_saldo' => 41280]);
    csLinkClass($workOrder, 850, '1753_2_ED 2_OPERATORE DELL\'INFANZIA_FRATTAMAGGIORE');
    $teachers = Product::factory()->costOnly()->create(['name' => 'FOR_Docenti']);
    $platform = Product::factory()->costOnly()->create(['name' => 'FOR_Piattaforma']);
    csCost($workOrder, $teachers, 4000);
    csCost($workOrder, $teachers, 900.85);
    csCost($workOrder, $platform, 180);

    $response = downloadStartedExport(csDownload());

    expect($response->headers->get('content-disposition'))->toContain('Riepilogo Corsi Formazione');
    $rows = csSheet($response);
    expect($rows[0])->toBe([...CS_FIXED_HEADERS, 'FOR_Docenti', 'FOR_Piattaforma', 'TOTALE COSTI'])
        ->and($rows[1])->toBe([
            'COM-12085', 'FOR_GOL_OPI_2', '1753_2_ED 2_OPERATORE DELL\'INFANZIA_FRATTAMAGGIORE', '1753_2_ED 2',
            'Operatore dell\'infanzia', 'Qualifica Group (CAM _ Frattamaggiore)', 1000.5, 41280, 4900.85, 180, 5080.85,
        ])
        ->and($rows)->toHaveCount(2);
});

it('leaves the class columns empty for a commessa without class and fills 0 for a missing product (AC-002)', function (): void {
    csActor();
    $withoutClass = csWorkOrder('COM-1', 'Senza classe');
    $other = csWorkOrder('COM-2', 'Altra');
    csCost($withoutClass, Product::factory()->costOnly()->create(['name' => 'B costo']), 50);
    csCost($other, Product::factory()->costOnly()->create(['name' => 'a costo']), 20);

    $rows = csSheet(downloadStartedExport(csDownload(['sortModel' => [['colId' => 'code', 'sort' => 'asc']]])));

    expect($rows[0])->toBe([...CS_FIXED_HEADERS, 'a costo', 'B costo', 'TOTALE COSTI'])
        ->and($rows[1])->toBe(['COM-1', 'Senza classe', null, null, null, null, null, null, 0, 50, 50])
        ->and($rows[2])->toBe(['COM-2', 'Altra', null, null, null, null, null, null, 20, 0, 20]);
});

it('exports only the commesse the grid filters select (AC-004)', function (): void {
    csActor();
    csWorkOrder('COM-100', 'Corso uno');
    csWorkOrder('COM-200', 'Corso due');

    $rows = csSheet(downloadStartedExport(csDownload(['filterModel' => ['code' => ['filterType' => 'text', 'type' => 'equals', 'filter' => 'COM-200']]])));

    expect(array_column(array_slice($rows, 1), 0))->toBe(['COM-200']);
});

it('leaves out the commesse of another parent category (AC-004)', function (): void {
    csActor();
    csWorkOrder('COM-100', 'Corso');
    csWorkOrder('COM-200', 'Consulenza ISO', category: ProductCategory::factory()->create(['parent_id' => null]));

    $rows = csSheet(downloadStartedExport(csDownload()));

    expect(array_column(array_slice($rows, 1), 0))->toBe(['COM-100']);
});

it('starts only from the page of a training parent category (AC-010)', function (?Closure $branch): void {
    csActor();
    csWorkOrder('COM-100', 'Corso');

    $response = test()->postJson(CS_URL, $branch === null ? [] : ['productCategoryBranchId' => $branch()], ['Accept-Language' => 'it']);

    $response->assertUnprocessable()->assertJsonValidationErrors('productCategoryBranchId');
    expect($response->json('errors.productCategoryBranchId.0'))->toContain('categoria di formazione');
})->with([
    'no category page ("Tutte")' => [null],
    'a category not linked to Formalab' => [fn (): int => ProductCategory::factory()->create(['parent_id' => null])->id],
    'a training subcategory' => [fn (): int => ProductCategory::factory()->create(['parent_id' => test()->training->id])->id],
]);

it('lists the training parent categories, linked roots only (AC-011)', function (): void {
    csActor(['viewAny']);
    formalabLinkCategory(ProductCategory::factory()->create(['parent_id' => null]), null, enabled: false);

    test()->getJson('/api/integrations/formalab/work-orders/course-summary/categories')
        ->assertOk()
        ->assertJsonPath('data.root_ids', [test()->training->id]);
});

it('leaves out the commesse the actor cannot see (AC-005)', function (): void {
    csWorkOrder('COM-300', 'Non mia');
    Permission::findOrCreate('work-orders.viewCosts');
    foreach (['viewAny', 'export'] as $ability) {
        Permission::findOrCreate("work-orders.{$ability}");
    }
    $user = User::factory()->create();
    $user->givePermissionTo(['work-orders.viewAny', 'work-orders.export', 'work-orders.viewCosts']);
    Sanctum::actingAs($user);

    $rows = csSheet(downloadStartedExport(csDownload()));

    expect($rows)->toHaveCount(1);
});

it('refuses without viewCosts or without export (AC-006)', function (array $abilities): void {
    csActor($abilities);

    csDownload()->assertForbidden();
})->with([
    'no viewCosts' => [['viewAny', 'export']],
    'no export' => [['viewAny', 'viewCosts']],
]);

it('refuses more commesse than the export cap', function (): void {
    csActor();
    config(['exports.max_rows' => 1]);
    csWorkOrder('COM-1', 'Uno');
    csWorkOrder('COM-2', 'Due');

    csDownload()->assertStatus(422);
});

it('cuts the edition out of the class code (AC-007)', function (string $code, string $edition): void {
    expect(ClassEdition::fromCode($code))->toBe($edition);
})->with([
    ['1753_2_ED 2_OPERATORE DELL\'INFANZIA_FRATTAMAGGIORE', '1753_2_ED 2'],
    ['79139_Intelligenza artificiale_Ed 3_PERO_LOMB', '79139_Intelligenza artificiale_Ed 3'],
    ['11351_3_ED_3_OPERATORE', '11351_3_ED_3'],
    ['75624_Operatore olistico_Ed10_Pero_LOMB', '75624_Operatore olistico_Ed10'],
    ['CORSO SENZA EDIZIONE', 'CORSO SENZA EDIZIONE'],
    ['', ''],
]);
