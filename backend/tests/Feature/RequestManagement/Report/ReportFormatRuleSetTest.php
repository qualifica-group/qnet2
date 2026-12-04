<?php

declare(strict_types=1);

use App\Enums\ReportFormatColor;
use App\Enums\ReportFormatOperator;
use App\Services\RequestManagement\Report\ReportFormatRuleSet;
use Illuminate\Foundation\Testing\RefreshDatabase;

// Spec 0453 AC-006: how a cell finds its conditional formatting color.

uses(RefreshDatabase::class);

it('AC-006: every comparison matches as its name says, between including both bounds', function (string $operator, int $cell, ?int $valueTo, bool $expected): void {
    expect(ReportFormatOperator::from($operator)->matches($cell, 5, $valueTo))->toBe($expected);
})->with([
    'gt above' => ['gt', 6, null, true],
    'gt equal' => ['gt', 5, null, false],
    'gte equal' => ['gte', 5, null, true],
    'gte below' => ['gte', 4, null, false],
    'lt below' => ['lt', 4, null, true],
    'lt equal' => ['lt', 5, null, false],
    'lte equal' => ['lte', 5, null, true],
    'lte above' => ['lte', 6, null, false],
    'eq equal' => ['eq', 5, null, true],
    'eq other' => ['eq', 0, null, false],
    'neq other' => ['neq', 0, null, true],
    'neq equal' => ['neq', 5, null, false],
    'between lower bound' => ['between', 5, 8, true],
    'between upper bound' => ['between', 8, 8, true],
    'between outside' => ['between', 9, 8, false],
    'between without upper bound' => ['between', 5, null, false],
]);

it('AC-006: the first matching rule wins, a rule without categories applies to all, a scoped one only to its own', function (): void {
    $rules = app(ReportFormatRuleSet::class);
    $rules->replace([
        ['column_key' => 'telefonate', 'operator' => 'eq', 'value' => 0, 'value_to' => null, 'color' => 'gray', 'category_keys' => ['10']],
        ['column_key' => 'telefonate', 'operator' => 'gt', 'value' => 5, 'value_to' => 3, 'color' => 'red', 'category_keys' => []],
        ['column_key' => 'telefonate', 'operator' => 'gt', 'value' => 2, 'value_to' => null, 'color' => 'yellow', 'category_keys' => []],
        ['column_key' => 'telefonate', 'operator' => 'eq', 'value' => 0, 'value_to' => null, 'color' => 'blue', 'category_keys' => []],
    ]);

    expect($rules->colorFor('10', 'telefonate', 0))->toBe(ReportFormatColor::Gray)
        ->and($rules->colorFor('20', 'telefonate', 0))->toBe(ReportFormatColor::Blue)
        ->and($rules->colorFor('20', 'telefonate', 7))->toBe(ReportFormatColor::Red)
        ->and($rules->colorFor('20', 'telefonate', 3))->toBe(ReportFormatColor::Yellow)
        ->and($rules->colorFor('20', 'telefonate', 1))->toBeNull()
        ->and($rules->colorFor('20', 'richiami', 7))->toBeNull()
        // value_to is kept only for "between".
        ->and($rules->all()[1]->value_to)->toBeNull();
});
