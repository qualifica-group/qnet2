<?php

declare(strict_types=1);

use App\Enums\ReportFormatColor;
use App\Models\ProductCategory;
use App\Models\ReportFormatRule;
use App\Models\User;
use App\RequestManagement\RequestModule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Spatie\Permission\Models\Permission;

// GET/PUT /api/request-management/report/format-rules (spec 0453 AC-001..AC-005).
// Fixtures are local closures, so the file runs alone in a parallel worker.

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->url = '/api/request-management/report/format-rules';
    $this->actor = function (array $permissions): User {
        $user = User::factory()->create();
        foreach ($permissions as $permission) {
            $user->givePermissionTo(Permission::findOrCreate($permission));
        }

        return $user;
    };
    $this->configurator = fn (): User => ($this->actor)([RequestModule::STATISTICS_PERMISSION, RequestModule::STATISTICS_CONFIGURE_PERMISSION]);
    $this->rule = fn (array $overrides = []): array => [
        'column_key' => 'telefonate',
        'operator' => 'gt',
        'value' => 5,
        'value_to' => null,
        'color' => 'red',
        'category_keys' => [],
        ...$overrides,
    ];
});

it('AC-001: GET returns rules, columns, categories with their active columns, palette and limit', function (): void {
    $gol = ProductCategory::factory()->reportable()->create(['name' => 'GOL']);
    ReportFormatRule::query()->create(['position' => 0, 'column_key' => 'telefonate', 'operator' => 'eq', 'value' => 0, 'color' => 'gray', 'category_keys' => [(string) $gol->id]]);
    Sanctum::actingAs(($this->actor)([RequestModule::STATISTICS_PERMISSION]));

    $response = $this->getJson($this->url)->assertOk()->assertJsonPath('success', true);

    expect($response->json('data.rules'))->toBe([[
        'column_key' => 'telefonate', 'operator' => 'eq', 'value' => 0, 'value_to' => null, 'color' => 'gray', 'category_keys' => [(string) $gol->id],
    ]])
        ->and(collect($response->json('data.columns'))->pluck('key')->all())->toBe(config('request-management-report.indicator_columns'))
        ->and($response->json('data.columns.0.label'))->toBe(__('request-management-report.headers.telefonate'))
        ->and($response->json('data.categories.0.key'))->toBe((string) $gol->id)
        ->and($response->json('data.categories.0.label'))->toBe('GOL')
        ->and($response->json('data.categories.0.columns'))->toContain('telefonate')
        ->and(collect($response->json('data.colors'))->pluck('key')->all())->toBe(ReportFormatColor::values())
        ->and($response->json('data.colors.0.fill'))->toMatch('/^#[0-9A-F]{6}$/')
        ->and($response->json('data.max_rules'))->toBe(200);
});

it('AC-001: GET needs request-statistics.view, a guest gets 401', function (): void {
    $this->getJson($this->url)->assertUnauthorized();

    Sanctum::actingAs(($this->actor)([]));
    $this->getJson($this->url)->assertForbidden();
});

it('AC-002: PUT replaces the list in the given order and the read-back returns it', function (): void {
    $gol = ProductCategory::factory()->reportable()->create(['name' => 'GOL']);
    ReportFormatRule::query()->create(['position' => 0, 'column_key' => 'richiami', 'operator' => 'eq', 'value' => 1, 'color' => 'blue', 'category_keys' => []]);
    Sanctum::actingAs(($this->configurator)());

    $rules = [
        ($this->rule)(['operator' => 'between', 'value' => 2, 'value_to' => 4, 'color' => 'yellow', 'category_keys' => [(string) $gol->id]]),
        ($this->rule)(['value_to' => 9]),
    ];
    $this->putJson($this->url, ['rules' => $rules])->assertOk();

    $read = $this->getJson($this->url)->json('data.rules');
    expect($read)->toHaveCount(2)
        ->and($read[0])->toMatchArray(['operator' => 'between', 'value' => 2, 'value_to' => 4, 'color' => 'yellow', 'category_keys' => [(string) $gol->id]])
        ->and($read[1])->toMatchArray(['operator' => 'gt', 'value' => 5, 'value_to' => null, 'color' => 'red', 'category_keys' => []]);

    $this->putJson($this->url, ['rules' => []])->assertOk()->assertJsonPath('data.rules', []);
    expect(ReportFormatRule::query()->count())->toBe(0);
});

it('AC-003: PUT without request-statistics.update is 403 and writes nothing', function (): void {
    Sanctum::actingAs(($this->actor)([RequestModule::STATISTICS_PERMISSION]));

    $this->putJson($this->url, ['rules' => [($this->rule)()]])->assertForbidden();

    expect(ReportFormatRule::query()->count())->toBe(0);
});

it('AC-004: PUT rejects invalid rules with 422', function (Closure $payload, string $field): void {
    $gol = ProductCategory::factory()->reportable()->create(['name' => 'GOL', 'report_columns' => ['telefonate']]);
    Sanctum::actingAs(($this->configurator)());

    $this->putJson($this->url, ['rules' => [($this->rule)($payload((string) $gol->id))]])
        ->assertUnprocessable()
        ->assertJsonValidationErrors([$field]);

    expect(ReportFormatRule::query()->count())->toBe(0);
})->with([
    'unknown column' => [fn (string $gol): array => ['column_key' => 'nope'], 'rules.0.column_key'],
    'unknown operator' => [fn (string $gol): array => ['operator' => 'like'], 'rules.0.operator'],
    'unknown color' => [fn (string $gol): array => ['color' => 'purple'], 'rules.0.color'],
    'negative value' => [fn (string $gol): array => ['value' => -1], 'rules.0.value'],
    'decimal value' => [fn (string $gol): array => ['value' => 1.5], 'rules.0.value'],
    'between without upper bound' => [fn (string $gol): array => ['operator' => 'between', 'value_to' => null], 'rules.0.value_to'],
    'between with upper bound below' => [fn (string $gol): array => ['operator' => 'between', 'value' => 5, 'value_to' => 4], 'rules.0.value_to'],
    'unknown category' => [fn (string $gol): array => ['category_keys' => ['999999']], 'rules.0.category_keys.0'],
    'repeated category' => [fn (string $gol): array => ['category_keys' => [$gol, $gol]], 'rules.0.category_keys.0'],
    'column not active in the chosen categories' => [fn (string $gol): array => ['column_key' => 'richiami', 'category_keys' => [$gol]], 'rules.0.column_key'],
]);

it('AC-004: PUT rejects more than 200 rules', function (): void {
    Sanctum::actingAs(($this->configurator)());

    $this->putJson($this->url, ['rules' => array_fill(0, 201, ($this->rule)())])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['rules']);
});

it('AC-005: a category no longer in the report drops out, and a rule left without categories is not returned', function (): void {
    $gol = ProductCategory::factory()->reportable()->create(['name' => 'GOL']);
    ReportFormatRule::query()->create(['position' => 0, 'column_key' => 'telefonate', 'operator' => 'gt', 'value' => 1, 'color' => 'red', 'category_keys' => ['999999']]);
    ReportFormatRule::query()->create(['position' => 1, 'column_key' => 'telefonate', 'operator' => 'gt', 'value' => 2, 'color' => 'blue', 'category_keys' => ['999999', (string) $gol->id]]);
    Sanctum::actingAs(($this->actor)([RequestModule::STATISTICS_PERMISSION]));

    $rules = $this->getJson($this->url)->assertOk()->json('data.rules');

    expect($rules)->toHaveCount(1)
        ->and($rules[0]['color'])->toBe('blue')
        ->and($rules[0]['category_keys'])->toBe([(string) $gol->id]);
});
