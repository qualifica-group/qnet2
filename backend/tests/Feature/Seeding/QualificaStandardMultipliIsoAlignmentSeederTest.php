<?php

use App\Enums\AttributeContext;
use App\Enums\LayoutFormScope;
use App\Models\AttributeLayout;
use App\Models\ProductCategory;
use App\Models\WorkOrder;
use Database\Seeders\QualificaStandardMultipliIsoAlignmentSeeder;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Testing\RefreshDatabase;

/**
 * "[OLD] STANDARD MULTIPLI" loses the SOA fields it got from the legacy import
 * and takes the "[OLD] ISO" Commessa form; values and other categories stay.
 */
uses(RefreshDatabase::class);

function multiStandardSection(string $id, array $codes, int $sortOrder = 0): array
{
    return [
        'id' => $id, 'title' => $id, 'sort_order' => $sortOrder, 'variant' => 'default', 'description' => null,
        'collapsible' => false, 'default_collapsed' => false, 'visible_when' => null, 'columns' => 2,
        'rows' => [['id' => "{$id}-0", 'items' => array_map(static fn (string $code): array => ['attribute_code' => $code, 'width' => 'half'], $codes)]],
    ];
}

function multiStandardForm(ProductCategory $category, AttributeContext $context, array $layout): AttributeLayout
{
    return AttributeLayout::query()->create([
        'product_category_id' => $category->id,
        'context' => $context,
        'form_mode' => LayoutFormScope::All,
        'layout' => $layout,
    ]);
}

function multiStandardCodes(ProductCategory $category, AttributeContext $context): array
{
    return $category->attributes()->wherePivot('context', $context->value)->pluck('code')->sort()->values()->all();
}

beforeEach(function (): void {
    $this->root = ProductCategory::factory()->create(['name' => QualificaStandardMultipliIsoAlignmentSeeder::ROOT, 'parent_id' => null]);
    $this->category = ProductCategory::factory()->create(['name' => QualificaStandardMultipliIsoAlignmentSeeder::CATEGORY, 'parent_id' => $this->root->id]);
    $this->soa = ProductCategory::factory()->create(['name' => '[OLD] Ente_Soa', 'parent_id' => null]);

    [, $scopo] = categoryTabAttribute(AttributeContext::WorkOrder, 'textarea', ['code' => 'scopo'], $this->root);
    [, $emissioni] = categoryTabAttribute(AttributeContext::WorkOrder, 'date', ['code' => 'soa_emissioni'], $this->category);
    [, $ultimaChiamata] = categoryTabAttribute(AttributeContext::WorkOrder, 'date', ['code' => 'soa_ultima_chiamata'], $this->category);
    [, $servizioSoa] = categoryTabAttribute(AttributeContext::Quote, 'text', ['code' => 'servizio_soa'], $this->category);
    categoryTabAttribute(AttributeContext::Quote, 'text', ['code' => 'grp1_employees_tot'], $this->category);

    $this->category->attributes()->attach($scopo->id, ['context' => AttributeContext::WorkOrder->value, 'is_required' => false, 'sort_order' => 0]);
    $this->soa->attributes()->attach([$emissioni->id, $ultimaChiamata->id], ['context' => AttributeContext::WorkOrder->value, 'is_required' => false, 'sort_order' => 0]);
    $this->soa->attributes()->attach($servizioSoa->id, ['context' => AttributeContext::Quote->value, 'is_required' => false, 'sort_order' => 0]);

    $this->rootLayout = ['sections' => [multiStandardSection('iso-focus', ['scopo'], 200)]];
    multiStandardForm($this->root, AttributeContext::WorkOrder, $this->rootLayout);
    $this->workOrderForm = multiStandardForm($this->category, AttributeContext::WorkOrder, ['sections' => [
        multiStandardSection('iso-focus', ['scopo']),
        multiStandardSection('soa-pianificazione', ['soa_emissioni']),
    ]]);
    $this->quoteForm = multiStandardForm($this->category, AttributeContext::Quote, ['sections' => [
        multiStandardSection('iso-g1', ['grp1_employees_tot']),
        multiStandardSection('soa-preliminari', ['servizio_soa']),
    ], 'canonical_order' => true]);
    $this->soaForm = multiStandardForm($this->soa, AttributeContext::WorkOrder, ['sections' => [multiStandardSection('soa-pianificazione', ['soa_emissioni'])]]);
});

it('drops the SOA fields of the Commessa and copies the [OLD] ISO form', function () {
    $this->seed(QualificaStandardMultipliIsoAlignmentSeeder::class);

    expect(multiStandardCodes($this->category, AttributeContext::WorkOrder))->toBe(['scopo'])
        ->and($this->workOrderForm->fresh()->layout)->toBe($this->rootLayout);
});

it('drops the SOA fields of the Offerta and keeps the per-standard groups', function () {
    $this->seed(QualificaStandardMultipliIsoAlignmentSeeder::class);

    $layout = $this->quoteForm->fresh()->layout;

    expect(multiStandardCodes($this->category, AttributeContext::Quote))->toBe(['grp1_employees_tot'])
        ->and(array_column($layout['sections'], 'id'))->toBe(['iso-g1'])
        ->and($layout['canonical_order'])->toBeTrue();
});

it('creates the Commessa form when the category has none', function () {
    $this->workOrderForm->delete();

    $this->seed(QualificaStandardMultipliIsoAlignmentSeeder::class);

    $form = AttributeLayout::query()->where('product_category_id', $this->category->id)->where('context', AttributeContext::WorkOrder)->sole();

    expect($form->layout)->toBe($this->rootLayout);
});

it('leaves the SOA categories and the stored values alone, and changes nothing on a second run', function () {
    $workOrder = WorkOrder::factory()->create(['attribute_values' => ['soa_emissioni' => '2024-05-02', 'scopo' => 'EA 28']]);

    $this->seed(QualificaStandardMultipliIsoAlignmentSeeder::class);
    $afterFirst = [$this->workOrderForm->fresh()->updated_at, $this->quoteForm->fresh()->updated_at];
    $this->travel(1)->minute();
    $this->seed(QualificaStandardMultipliIsoAlignmentSeeder::class);

    expect(multiStandardCodes($this->soa, AttributeContext::WorkOrder))->toBe(['soa_emissioni', 'soa_ultima_chiamata'])
        ->and(multiStandardCodes($this->soa, AttributeContext::Quote))->toBe(['servizio_soa'])
        ->and(array_column($this->soaForm->fresh()->layout['sections'], 'id'))->toBe(['soa-pianificazione'])
        ->and($workOrder->fresh()->attribute_values)->toBe(['soa_emissioni' => '2024-05-02', 'scopo' => 'EA 28'])
        ->and([$this->workOrderForm->fresh()->updated_at, $this->quoteForm->fresh()->updated_at])->toEqual($afterFirst);
});

it('fails loudly without the category under [OLD] ISO', function () {
    $this->category->update(['parent_id' => null]);

    $this->seed(QualificaStandardMultipliIsoAlignmentSeeder::class);
})->throws(ModelNotFoundException::class);
