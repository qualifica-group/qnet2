<?php

declare(strict_types=1);

namespace App\Services\RequestManagement\Report;

use App\Enums\ReportFormatColor;
use App\Models\ReportFormatRule;

/**
 * The read side of the statistics' conditional formatting (spec 0453
 * data_contract): the saved rules, the columns and report categories a rule
 * may name (each category with its active columns, D-8) and the palette.
 * Categories no longer among the report branches drop out of the rules, and
 * a rule left without any of its categories is not returned (D-7).
 */
final class ReportFormatRuleCatalog
{
    public function __construct(
        private readonly ReportBranchResolver $branches,
        private readonly ReportFormatRuleSet $rules,
    ) {}

    /**
     * @return array{rules: array<int, array<string, mixed>>, columns: array<int, array{key: string, label: string}>, categories: array<int, array<string, mixed>>, colors: array<int, array{key: string, fill: string, text: string}>, max_rules: int}
     */
    public function build(): array
    {
        $branches = $this->branches->resolve();
        $columnsByBranch = self::activeColumnsByBranch($branches);

        return [
            'rules' => $this->rules($columnsByBranch),
            'columns' => array_map(
                static fn (string $key): array => ['key' => $key, 'label' => __("request-management-report.headers.{$key}")],
                self::catalogColumns(),
            ),
            'categories' => array_map(
                static fn (ReportBranch $branch): array => [
                    'key' => $branch->key,
                    'label' => $branch->label,
                    'path_label' => $branch->pathLabel,
                    'depth' => $branch->depth,
                    'parent_key' => $branch->parentKey,
                    'columns' => $columnsByBranch[$branch->key],
                ],
                $branches,
            ),
            'colors' => array_map(
                static fn (ReportFormatColor $color): array => ['key' => $color->value, 'fill' => "#{$color->fill()}", 'text' => "#{$color->text()}"],
                ReportFormatColor::cases(),
            ),
            'max_rules' => ReportFormatRuleSet::MAX_RULES,
        ];
    }

    /**
     * Branch key => the columns configured for it, in catalog order.
     *
     * @param  array<int, ReportBranch>  $branches
     * @return array<string, array<int, string>>
     */
    public static function activeColumnsByBranch(array $branches): array
    {
        $map = [];
        foreach ($branches as $branch) {
            $map[$branch->key] = array_values(array_filter(
                self::catalogColumns(),
                static fn (string $column): bool => $branch->categoryIdsFor($column) !== null,
            ));
        }

        return $map;
    }

    /**
     * @return array<int, string>
     */
    public static function catalogColumns(): array
    {
        return array_values((array) config('request-management-report.indicator_columns'));
    }

    /**
     * @param  array<string, array<int, string>>  $columnsByBranch
     * @return array<int, array<string, mixed>>
     */
    private function rules(array $columnsByBranch): array
    {
        $rules = [];

        foreach ($this->rules->all() as $rule) {
            $categoryKeys = array_values(array_filter(
                $rule->category_keys,
                static fn (string $key): bool => isset($columnsByBranch[$key]),
            ));

            if ($rule->category_keys !== [] && $categoryKeys === []) {
                continue;
            }

            $rules[] = $this->ruleData($rule, $categoryKeys);
        }

        return $rules;
    }

    /**
     * @param  array<int, string>  $categoryKeys
     * @return array<string, mixed>
     */
    private function ruleData(ReportFormatRule $rule, array $categoryKeys): array
    {
        return [
            'column_key' => $rule->column_key,
            'operator' => $rule->operator->value,
            'value' => $rule->value,
            'value_to' => $rule->value_to,
            'color' => $rule->color->value,
            'category_keys' => $categoryKeys,
        ];
    }
}
