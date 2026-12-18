<?php

declare(strict_types=1);

use App\Models\Attribute;
use App\Models\Opportunity;
use App\Models\OpportunityProductLine;
use App\Models\ProductCategory;
use App\Models\Quote;
use App\Models\Registry;
use Database\Seeders\RequestUserRegistryBackfillSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Activitylog\Models\Activity;

// One-shot 2026-12-16: the "Anagrafica Utente" field gets the registry each
// request had before its client was moved to the Regione.

uses(RefreshDatabase::class);

function userRegistryBackfillCategory(): ProductCategory
{
    $field = Attribute::factory()->ofType('relation')->create([
        'code' => 'user_registry',
        'name' => 'Anagrafica Utente',
        'relation_target' => ['entity_type' => 'registries', 'cardinality' => 'one', 'for_select_resource' => 'registries'],
    ]);
    $category = ProductCategory::factory()->create();
    $category->attributes()->attach($field->id, ['is_required' => false, 'sort_order' => 0, 'context' => 'quote']);

    return $category;
}

/**
 * @param  array<string, mixed>  $values
 */
function userRegistryBackfillQuote(int $id, ProductCategory $category, array $values = []): Quote
{
    $opportunity = Opportunity::factory()->create();
    OpportunityProductLine::factory()->create(['opportunity_id' => $opportunity->id, 'product_category_id' => $category->id]);
    $quote = Quote::factory()->for($opportunity)->create(['id' => $id]);
    $quote->forceFill(['attribute_values' => $values])->saveQuietly();

    return $quote;
}

function userRegistryBackfillTransfer(Quote $quote, int $fromId): void
{
    activity('quotes')->performedOn($quote)->event('registry_transferred')
        ->withProperties(['from' => ['id' => $fromId, 'name' => 'Person'], 'to' => ['id' => 1, 'name' => 'Regione'], 'kind' => 'registry_id'])
        ->log('Client transferred');
}

function userRegistryBackfillValue(int $quoteId): mixed
{
    return Quote::query()->findOrFail($quoteId)->attribute_values['user_registry'] ?? null;
}

it('fills the field from the latest client transfer in the log and from the name match', function () {
    $category = userRegistryBackfillCategory();
    $person = Registry::factory()->withPersonalData()->create();
    $earlier = Registry::factory()->withPersonalData()->create();
    $fromLog = userRegistryBackfillQuote(33126, $category);
    userRegistryBackfillTransfer($fromLog, $earlier->id);
    userRegistryBackfillTransfer($fromLog, $person->id);
    $named = Registry::factory()->withPersonalData()->create(['id' => 21768]);
    userRegistryBackfillQuote(32913, $category);

    $this->seed(RequestUserRegistryBackfillSeeder::class);

    expect(userRegistryBackfillValue(33126))->toBe($person->id)
        ->and(userRegistryBackfillValue(32913))->toBe($named->id)
        ->and(Activity::query()->where('event', 'user_registry.backfilled')->where('subject_id', 33126)->value('properties')['source'])->toBe('activity_log');
});

it('fills 33116, which keeps its commessa, from its client transfer', function () {
    $category = userRegistryBackfillCategory();
    $person = Registry::factory()->withPersonalData()->create();
    userRegistryBackfillTransfer(userRegistryBackfillQuote(33116, $category), $person->id);

    $this->seed(RequestUserRegistryBackfillSeeder::class);

    expect(userRegistryBackfillValue(33116))->toBe($person->id);
});

it('never overwrites a filled field, skips what it cannot resolve and changes nothing on a re-run', function () {
    $category = userRegistryBackfillCategory();
    $kept = Registry::factory()->withPersonalData()->create();
    $person = Registry::factory()->withPersonalData()->create();
    userRegistryBackfillTransfer(userRegistryBackfillQuote(33113, $category, ['user_registry' => $kept->id]), $person->id);
    userRegistryBackfillQuote(33109, $category);
    userRegistryBackfillTransfer(userRegistryBackfillQuote(32954, $category), $person->id);
    userRegistryBackfillQuote(32977, $category);

    $this->seed(RequestUserRegistryBackfillSeeder::class);
    $this->seed(RequestUserRegistryBackfillSeeder::class);

    expect(userRegistryBackfillValue(33113))->toBe($kept->id)
        ->and(userRegistryBackfillValue(33109))->toBeNull()
        ->and(userRegistryBackfillValue(32954))->toBe($person->id)
        ->and(userRegistryBackfillValue(32977))->toBeNull()
        ->and(Activity::query()->where('event', 'user_registry.backfilled')->count())->toBe(1);
});
