<?php

declare(strict_types=1);

namespace App\Services\RequestManagement\Report;

use App\Enums\ReportFormatColor;
use App\Enums\ReportFormatOperator;
use App\Models\ReportFormatRule;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

/**
 * The conditional formatting rules of the statistics (spec 0453), read ONCE
 * per instance: a report run evaluates every cell from memory. The first
 * rule, in priority order, matching the cell's category, column and value
 * gives its color (D-3); a rule without categories applies to all of them.
 */
final class ReportFormatRuleSet
{
    public const int MAX_RULES = 200;

    /** @var Collection<int, ReportFormatRule>|null */
    private ?Collection $rules = null;

    /**
     * @return Collection<int, ReportFormatRule> priority order
     */
    public function all(): Collection
    {
        return $this->rules ??= ReportFormatRule::query()->orderBy('position')->orderBy('id')->get();
    }

    public function colorFor(string $categoryKey, string $column, int $value): ?ReportFormatColor
    {
        foreach ($this->all() as $rule) {
            if ($rule->column_key === $column
                && ($rule->category_keys === [] || in_array($categoryKey, $rule->category_keys, true))
                && $rule->operator->matches($value, $rule->value, $rule->value_to)) {
                return $rule->color;
            }
        }

        return null;
    }

    /**
     * Replaces every rule, keeping the given order as the priority.
     *
     * @param  array<int, array{column_key: string, operator: string, value: int, value_to?: int|null, color: string, category_keys: array<int, string>}>  $rules
     */
    public function replace(array $rules): void
    {
        DB::transaction(function () use ($rules): void {
            ReportFormatRule::query()->delete();

            foreach (array_values($rules) as $position => $rule) {
                $operator = ReportFormatOperator::from($rule['operator']);

                ReportFormatRule::query()->create([
                    'position' => $position,
                    'column_key' => $rule['column_key'],
                    'operator' => $operator,
                    'value' => (int) $rule['value'],
                    'value_to' => $operator === ReportFormatOperator::Between ? (int) $rule['value_to'] : null,
                    'color' => ReportFormatColor::from($rule['color']),
                    'category_keys' => array_values(array_map('strval', $rule['category_keys'])),
                ]);
            }
        });

        $this->rules = null;
    }
}
