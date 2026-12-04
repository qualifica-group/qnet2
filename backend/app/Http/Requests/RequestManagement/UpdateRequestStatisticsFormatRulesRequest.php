<?php

declare(strict_types=1);

namespace App\Http\Requests\RequestManagement;

use App\Enums\ReportFormatColor;
use App\Enums\ReportFormatOperator;
use App\Services\RequestManagement\Report\ReportBranchResolver;
use App\Services\RequestManagement\Report\ReportFormatRuleCatalog;
use App\Services\RequestManagement\Report\ReportFormatRuleSet;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Validates PUT /api/request-management/report/format-rules (spec 0453): the
 * full, ordered replacement of the conditional formatting rules. Columns,
 * comparisons, colors and categories come from allow-lists; a "between"
 * needs an upper bound not below the lower one, and a rule limited to some
 * categories must name a column active in at least one of them (D-8).
 * Authorization stays in the controller (`request-statistics.update`).
 */
class UpdateRequestStatisticsFormatRulesRequest extends FormRequest
{
    private const int MAX_VALUE = 1_000_000;

    /** @var array<string, array<int, string>>|null */
    private ?array $columnsByBranch = null;

    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'rules' => ['present', 'array', 'max:'.ReportFormatRuleSet::MAX_RULES],
            'rules.*' => ['array:column_key,operator,value,value_to,color,category_keys'],
            'rules.*.column_key' => ['required', 'string', Rule::in(ReportFormatRuleCatalog::catalogColumns())],
            'rules.*.operator' => ['required', Rule::enum(ReportFormatOperator::class)],
            'rules.*.value' => ['required', 'integer', 'min:0', 'max:'.self::MAX_VALUE],
            'rules.*.value_to' => ['nullable', 'integer', 'min:0', 'max:'.self::MAX_VALUE, 'required_if:rules.*.operator,'.ReportFormatOperator::Between->value],
            'rules.*.color' => ['required', Rule::enum(ReportFormatColor::class)],
            'rules.*.category_keys' => ['present', 'array'],
            'rules.*.category_keys.*' => ['string', 'distinct', Rule::in(array_keys($this->columnsByBranch()))],
        ];
    }

    /**
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [function (Validator $validator): void {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            foreach ((array) $this->input('rules', []) as $index => $rule) {
                $this->validateBounds($validator, (int) $index, (array) $rule);
                $this->validateColumnInScope($validator, (int) $index, (array) $rule);
            }
        }];
    }

    /**
     * @param  array<string, mixed>  $rule
     */
    private function validateBounds(Validator $validator, int $index, array $rule): void
    {
        if ($rule['operator'] === ReportFormatOperator::Between->value && (int) $rule['value_to'] < (int) $rule['value']) {
            $validator->errors()->add("rules.{$index}.value_to", __('validation.gte.numeric', ['attribute' => 'value_to', 'value' => $rule['value']]));
        }
    }

    /**
     * @param  array<string, mixed>  $rule
     */
    private function validateColumnInScope(Validator $validator, int $index, array $rule): void
    {
        $categoryKeys = (array) $rule['category_keys'];
        if ($categoryKeys === []) {
            return;
        }

        $columnsByBranch = $this->columnsByBranch();
        foreach ($categoryKeys as $key) {
            if (in_array($rule['column_key'], $columnsByBranch[$key] ?? [], true)) {
                return;
            }
        }

        $validator->errors()->add("rules.{$index}.column_key", __('validation.in', ['attribute' => 'column_key']));
    }

    /**
     * @return array<string, array<int, string>>
     */
    private function columnsByBranch(): array
    {
        return $this->columnsByBranch ??= ReportFormatRuleCatalog::activeColumnsByBranch(
            app(ReportBranchResolver::class)->resolve(),
        );
    }
}
