<?php

declare(strict_types=1);

use App\Models\Attribute;
use App\Models\Contact;
use App\Models\Opportunity;
use App\Models\OpportunityProductLine;
use App\Models\ProductCategory;
use App\Models\Quote;
use App\Models\Registry;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Spatie\Permission\Models\Permission;

// Spec 0445: the Codice fiscale / Telefono / Email columns of a registry flexible field.

uses(RefreshDatabase::class);

function registryContactCategory(): ProductCategory
{
    foreach (['viewAny', 'update', 'viewAll'] as $ability) {
        Permission::findOrCreate("request-management.{$ability}");
    }

    Sanctum::actingAs(User::factory()->create()->givePermissionTo(['request-management.viewAny', 'request-management.update', 'request-management.viewAll']));

    $registryField = Attribute::factory()->ofType('relation')->create([
        'code' => 'user_registry',
        'name' => 'Anagrafica Utente',
        'relation_target' => ['entity_type' => 'registries', 'cardinality' => 'one', 'for_select_resource' => 'registries'],
    ]);
    $userField = Attribute::factory()->ofType('relation')->create([
        'code' => 'tutor',
        'name' => 'Tutor',
        'relation_target' => ['entity_type' => 'users', 'cardinality' => 'one', 'for_select_resource' => 'users'],
    ]);

    $category = ProductCategory::factory()->create();
    $category->attributes()->attach($registryField->id, ['is_required' => false, 'sort_order' => 0, 'context' => 'quote']);
    $category->attributes()->attach($userField->id, ['is_required' => false, 'sort_order' => 1, 'context' => 'quote']);

    return $category;
}

/**
 * @param  array<string, string>  $contacts  type => primary value
 */
function registryContactPerson(?string $taxCode, array $contacts = []): Registry
{
    $registry = Registry::factory()->withPersonalData(static fn ($card) => $card->individual()->state(['tax_code' => $taxCode]))->create();
    $card = $registry->personalData;

    foreach ($contacts as $type => $value) {
        Contact::factory()->create(['contactable_type' => 'personal_data', 'contactable_id' => $card->id, 'type' => $type, 'value' => $value, 'is_primary' => true]);
        Contact::factory()->create(['contactable_type' => 'personal_data', 'contactable_id' => $card->id, 'type' => $type, 'value' => "secondary-{$value}", 'is_primary' => false]);
    }

    return $registry;
}

function registryContactQuote(ProductCategory $category, ?Registry $person): Quote
{
    $client = Registry::factory()->withPersonalData(static fn ($card) => $card->company()->state(['tax_code' => '80011990639']))->create();
    $opportunity = Opportunity::factory()->create(['registry_id' => $client->id]);
    OpportunityProductLine::factory()->create(['opportunity_id' => $opportunity->id, 'product_category_id' => $category->id]);
    $quote = Quote::factory()->for($opportunity)->create();
    $quote->forceFill(['attribute_values' => $person === null ? [] : ['user_registry' => $person->id]])->save();

    return $quote;
}

/**
 * @param  array<string, mixed>  $payload
 * @return array<int, array<string, mixed>>
 */
function registryContactRows(ProductCategory $category, array $payload = []): array
{
    return test()->postJson('/api/tables/request-management/rows', [
        'startRow' => 0, 'endRow' => 25, 'productCategoryId' => $category->id, ...$payload,
    ])->assertOk()->json('items');
}

it('AC-001: emits the three read-only columns right after a registry field only', function () {
    $category = registryContactCategory();

    $columns = collect($this->getJson("/api/tables/request-management/columns?product_category_id={$category->id}", ['Accept-Language' => 'it'])
        ->assertOk()->json('data.columns'));
    $ids = $columns->pluck('id')->filter(static fn (string $id): bool => str_starts_with($id, 'attr.'))->values()->all();
    $taxCode = $columns->keyBy('id')['attr.user_registry.tax_code'];

    expect($ids)->toBe(['attr.user_registry', 'attr.user_registry.tax_code', 'attr.user_registry.phone', 'attr.user_registry.email', 'attr.tutor'])
        ->and($taxCode['label'])->toBe('Anagrafica Utente · Codice fiscale')
        ->and($taxCode['editable'])->toBeFalse()
        ->and($taxCode['visible'])->toBeTrue()
        ->and($taxCode['filterType'])->toBe('text');
});

it('AC-002: reads the field registry data, not the client, and null without a registry', function () {
    $category = registryContactCategory();
    $person = registryContactPerson('RSSMRA80A01H501U', ['phone' => '3330000001', 'email' => 'mario@example.test']);
    $filled = registryContactQuote($category, $person);
    $empty = registryContactQuote($category, null);

    $rows = collect(registryContactRows($category))->keyBy('id');

    expect($rows[$filled->id]['attr.user_registry.tax_code'])->toBe('RSSMRA80A01H501U')
        ->and($rows[$filled->id]['attr.user_registry.phone'])->toBe('3330000001')
        ->and($rows[$filled->id]['attr.user_registry.email'])->toBe('mario@example.test')
        ->and($rows[$filled->id]['tax_code'])->toBe('80011990639')
        ->and($rows[$empty->id]['attr.user_registry.tax_code'])->toBeNull()
        ->and($rows[$empty->id]['attr.user_registry.email'])->toBeNull();
});

it('AC-003: filters by text and by the blank entry, and sorts', function () {
    $category = registryContactCategory();
    $mario = registryContactQuote($category, registryContactPerson('RSSMRA80A01H501U', ['phone' => '3330000002', 'email' => 'mario@example.test']));
    $anna = registryContactQuote($category, registryContactPerson('VRDNNA85B41F839X', ['phone' => '3330000001']));
    $none = registryContactQuote($category, null);

    $byTaxCode = registryContactRows($category, ['filterModel' => [
        'attr.user_registry.tax_code' => ['filterType' => 'text', 'type' => 'contains', 'filter' => 'RSSMRA'],
    ]]);
    $byEmail = registryContactRows($category, ['filterModel' => [
        'attr.user_registry.email' => ['filterType' => 'text', 'type' => 'contains', 'filter' => 'mario@'],
    ]]);
    $blankEmail = registryContactRows($category, ['filterModel' => [
        'attr.user_registry.email' => ['filterType' => 'set', 'values' => [null]],
    ]]);
    $byPhone = registryContactRows($category, ['sortModel' => [['colId' => 'attr.user_registry.phone', 'sort' => 'desc']]]);

    expect(array_column($byTaxCode, 'id'))->toBe([$mario->id])
        ->and(array_column($byEmail, 'id'))->toBe([$mario->id])
        ->and(array_column($blankEmail, 'id'))->toEqualCanonicalizing([$anna->id, $none->id])
        ->and(array_slice(array_column($byPhone, 'id'), 0, 2))->toBe([$mario->id, $anna->id]);
});

it('AC-004: lists the distinct values of the filtered rows with the blank entry', function () {
    $category = registryContactCategory();
    registryContactQuote($category, registryContactPerson('RSSMRA80A01H501U'));
    registryContactQuote($category, null);
    registryContactPerson('ZZZZZZ99Z99Z999Z');

    $values = $this->postJson('/api/tables/request-management/values', [
        'columnId' => 'attr.user_registry.tax_code',
        'productCategoryId' => $category->id,
    ])->assertOk()->json('data.values');

    expect($values)->toBe([null, 'RSSMRA80A01H501U']);
});

it('AC-005: refuses a cell edit on a contact column', function () {
    $category = registryContactCategory();
    $quote = registryContactQuote($category, registryContactPerson('RSSMRA80A01H501U'));

    $this->patchJson("/api/tables/request-management/rows/{$quote->id}", [
        'column' => 'attr.user_registry.tax_code',
        'value' => 'XXXXXX00X00X000X',
    ])->assertStatus(422);

    expect($quote->fresh()->attribute_values)->toBe(['user_registry' => $quote->attribute_values['user_registry']]);
});

it('AC-002: the row returned by a field edit carries the new registry data', function () {
    $category = registryContactCategory();
    $quote = registryContactQuote($category, registryContactPerson('RSSMRA80A01H501U'));
    $other = registryContactPerson('VRDNNA85B41F839X', ['email' => 'anna@example.test']);

    $row = $this->patchJson("/api/tables/request-management/rows/{$quote->id}", [
        'column' => 'attr.user_registry',
        'value' => $other->id,
    ])->assertOk()->json('data');

    expect($row['attr.user_registry.tax_code'])->toBe('VRDNNA85B41F839X')
        ->and($row['attr.user_registry.email'])->toBe('anna@example.test');
});
