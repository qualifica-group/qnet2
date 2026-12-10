<?php

use App\Models\ProductCategory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Integrations\Formalab\Models\FormalabCategorySetting;
use Integrations\Formalab\Seeders\UnmapCreditDatesSeeder;
use Integrations\Formalab\Services\CourseFieldWriter;
use Integrations\Formalab\Services\MappedFieldLock;

uses(RefreshDatabase::class);

function creditDatesMapOf(ProductCategory $category): ?array
{
    return FormalabCategorySetting::query()->where('product_category_id', $category->id)->value('field_map');
}

it('removes the two credit dates from every saved map and keeps the other pairs', function () {
    $root = ProductCategory::factory()->create();
    $child = ProductCategory::factory()->create(['parent_id' => $root->id]);
    $inheriting = ProductCategory::factory()->create(['parent_id' => $root->id]);
    formalabLinkCategory($root, formalabSuggestedMap());
    formalabLinkCategory($child, formalabSuggestedMap(), false);
    formalabLinkCategory($inheriting, null, false);

    $this->seed(UnmapCreditDatesSeeder::class);

    $expected = collect(formalabSuggestedMap())
        ->reject(fn (array $pair): bool => in_array($pair['formalab_field'], UnmapCreditDatesSeeder::UNMAPPED_FIELDS, true))
        ->values()
        ->all();
    expect(creditDatesMapOf($root))->toBe($expected)->toHaveCount(10)
        ->and(creditDatesMapOf($child))->toBe($expected)
        ->and(creditDatesMapOf($inheriting))->toBeNull();
});

it('unlocks the two fields on the commessa and keeps their values', function () {
    $workOrder = formalabGolWorkOrder(['gol_anticipo_data_accredito' => '2026-05-04', 'gol_saldo_data_accredito' => '2026-09-01']);
    $categoryIds = $workOrder->quoteLines->pluck('product.category_id')->all();
    expect(app(MappedFieldLock::class)->lockedCodes($categoryIds))->toContain('gol_anticipo_data_accredito', 'gol_saldo_data_accredito');

    $this->seed(UnmapCreditDatesSeeder::class);

    $locked = app(MappedFieldLock::class)->lockedCodes($categoryIds);
    expect($locked)->not->toContain('gol_anticipo_data_accredito')
        ->and($locked)->not->toContain('gol_saldo_data_accredito')
        ->and($locked)->toContain('gol_data_inizio_corso')
        ->and($workOrder->fresh()->attribute_values)->toMatchArray([
            'gol_anticipo_data_accredito' => '2026-05-04',
            'gol_saldo_data_accredito' => '2026-09-01',
        ])
        ->and(app(CourseFieldWriter::class)->isEligible($workOrder->fresh()))->toBeTrue();
});

it('changes nothing on a second run', function () {
    $category = ProductCategory::factory()->create();
    formalabLinkCategory($category, formalabSuggestedMap());

    $this->seed(UnmapCreditDatesSeeder::class);
    $updatedAt = FormalabCategorySetting::query()->where('product_category_id', $category->id)->value('updated_at');
    $this->travel(1)->minutes();
    $this->seed(UnmapCreditDatesSeeder::class);

    expect(FormalabCategorySetting::query()->where('product_category_id', $category->id)->value('updated_at'))->toEqual($updatedAt)
        ->and(creditDatesMapOf($category))->toHaveCount(10);
});
