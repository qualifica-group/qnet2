<?php

namespace App\Http\Requests\Export;

use App\Enums\WorkOrderType;
use App\Http\Requests\Table\TableRowsRequest;
use App\Services\Table\AdvancedFilterApplier;
use App\Services\Table\CustomFilterRuleValidator;
use App\Tables\CategoryTabs\FilterScopedAttributeColumns;
use App\Tables\ProductCategoryScopable;
use App\Tables\TableDefinition;
use App\Tables\TableRegistry;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Validates POST /api/exports/{domain} (spec 0014).
 *
 * The domain is unknown at boot, so the TableDefinition is resolved here from
 * the {domain} route segment — an UNKNOWN domain surfaces as 404 BEFORE
 * validation runs (TableRegistry::resolve throws ModelNotFoundException),
 * mirroring TableRowsRequest. `columns[].colId`/`sortModel[].colId`/
 * `filterModel` keys are allow-listed against the resolved definition; the
 * client-supplied `header` is validated only for shape (string, ≤255) — it is
 * used SOLELY as a file column label, never in any query.
 *
 * Authorization is intentionally NOT handled here (the controller enforces
 * the `{domain}.export` ability via the definition's modelClass(), which this
 * FormRequest does not see resolved before the controller runs).
 *
 * `opportunityId` (spec 0067, D-5) scopes the `quotes` export to one
 * Opportunity's Offerte — a no-op key for every other domain, mirroring
 * `TableRowsRequest`. `quoteId` (spec 0095, D-8) is the same mechanism for
 * `work-orders`, scoped to one Quote's own Commesse. Unlike
 * `columns`/`sortModel`/`filterModel`, neither is used to scope
 * `definition()` here: the allow-lists they feed (columnIds,
 * sortableColumnIds, filterableColumnIds) are identical scoped or not (D-1),
 * so there is nothing for the scope to widen or narrow at validation time.
 * The value only starts mattering once ExportController::store() freezes it
 * into ExportRun::state for GenerateExportJob to re-apply asynchronously.
 */
class CreateExportRequest extends FormRequest
{
    private const int LABEL_MAX_LENGTH = 120;

    private ?TableDefinition $resolvedDefinition = null;

    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $definition = $this->definition();

        return [
            'format' => ['required', 'string', Rule::in(config('exports.formats'))],
            // Spec 0465: the name shown in "I miei export" (the client's module label); the file name when absent.
            'label' => ['nullable', 'string', 'max:'.self::LABEL_MAX_LENGTH],

            'columns' => ['required', 'array', 'min:1'],
            'columns.*.colId' => ['required', 'string', Rule::in($this->columnIds($definition))],
            'columns.*.header' => ['required', 'string', 'max:255'],

            'sortModel' => ['sometimes', 'array'],
            'sortModel.*' => ['array'],
            'sortModel.*.colId' => ['required_with:sortModel.*', 'string', Rule::in($definition->sortableColumnIds())],
            'sortModel.*.sort' => ['required_with:sortModel.*', 'string', Rule::in(['asc', 'desc'])],

            'filterModel' => ['sometimes', 'array'],
            'filterModel.*' => ['array'],

            // Same cap as the rows endpoint: the export carries the very term
            // the grid is filtered by, so the two must never diverge.
            'search' => ['sometimes', 'nullable', 'string', 'max:'.TableRowsRequest::SEARCH_MAX_LENGTH],

            // Spec 0032: the grid's applied advanced filters, so the file
            // holds the rows the grid shows. Names/values are checked against
            // the definition's catalogue in withValidator() below.
            'advancedFilters' => ['sometimes', 'nullable', 'array'],

            // Spec 0158: the grid's applied custom filter rule set, so the
            // export matches the grid exactly when one is active (it REPLACES
            // filterModel/advancedFilters at generation time — see
            // ExportService/TableQueryBuilder::build()).
            'customFilterRules' => ['sometimes', 'nullable', 'array'],

            // Spec 0067, D-5: scopes a `quotes` export to one Opportunity's
            // Offerte — a no-op key for every other domain.
            'opportunityId' => ['sometimes', 'nullable', 'integer', Rule::exists('opportunities', 'id')],

            // Spec 0095, D-8: scopes a `work-orders` export to one Quote's
            // own Commesse — a no-op key for every other domain.
            'quoteId' => ['sometimes', 'nullable', 'integer', Rule::exists('quotes', 'id')],

            // Spec 0199: scopes an `opportunities`/`quotes`/`work-orders`/`tasks`
            // export to one client's records — a no-op key for every other domain.
            'registryId' => ['sometimes', 'nullable', 'integer', Rule::exists('registries', 'id')],

            // Scopes a category-tab grid (e.g. `request-management`) to the
            // selected single-category tab, as the rows request does: its rows
            // and its `attr.*` columns.
            'productCategoryId' => ['sometimes', 'nullable', 'integer', Rule::exists('product_categories', 'id')],

            // Spec 0439: scopes an `opportunities`/`quotes`/`work-orders` export to
            // the parent category of the menu page it starts from.
            'productCategoryBranchId' => ['sometimes', 'nullable', 'integer', Rule::exists('product_categories', 'id')],

            // Spec 0336: scopes `commission-configurations` to the rules of one
            // Referente (the Referente detail's card) — a no-op key for every other domain.
            'referentId' => ['sometimes', 'nullable', 'integer', Rule::exists('referents', 'id')],

            // Spec 0359, D-2: restricts a `work-orders` export to one commessa type
            // (the "Commesse" page sends `processing`) - a no-op key for every other domain.
            'work_order_type' => ['sometimes', 'nullable', Rule::enum(WorkOrderType::class)],
        ];
    }

    /**
     * Cross-field checks Laravel rules can't express cleanly: every
     * filterModel key must be within the filterable whitelist, and every
     * advancedFilters entry within the definition's catalogue.
     */
    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $filterModel = $this->input('filterModel');

            if (is_array($filterModel)) {
                $filterable = $this->definition()->filterableColumnIds();

                foreach (array_keys($filterModel) as $columnId) {
                    if (! in_array($columnId, $filterable, true)) {
                        $validator->errors()->add(
                            "filterModel.{$columnId}",
                            "Filtering is not allowed on column [{$columnId}]."
                        );
                    }
                }
            }

            $advancedFilters = $this->input('advancedFilters');

            if (is_array($advancedFilters)) {
                $catalog = array_column($this->definition()->advancedFilters(), null, 'name');
                $errors = app(AdvancedFilterApplier::class)->validate($catalog, $advancedFilters);

                foreach ($errors as $name => $message) {
                    $validator->errors()->add("advancedFilters.{$name}", $message);
                }
            }

            $customFilterRules = $this->input('customFilterRules');

            if ($customFilterRules !== null) {
                $errors = app(CustomFilterRuleValidator::class)->validate($this->definition(), $customFilterRules);

                foreach ($errors as $key => $message) {
                    $validator->errors()->add($key === '' ? 'customFilterRules' : "customFilterRules.{$key}", $message);
                }
            }
        });
    }

    /**
     * Every column the grid can show (the allow-list for `columns[].colId` —
     * every VISIBLE-or-not column may be exported, unlike sortable/filterable).
     * The grid catalogue, not the raw `columns()`: it adds the default `id` and
     * `old_id` columns (InjectsDefaultIdColumn) and the custom fields, and a
     * user who shows one of them must be able to export it. Same allow-list as
     * TablePreferencesRequest.
     *
     * @return array<int, string>
     */
    private function columnIds(TableDefinition $definition): array
    {
        return array_keys($definition->defaultColumnLayout());
    }

    /**
     * Resolve the TableDefinition for the route's {domain}. Unknown domain →
     * ModelNotFoundException → 404 (before any validation runs). Resolved once
     * per request.
     */
    private function definition(): TableDefinition
    {
        if ($this->resolvedDefinition === null) {
            $domain = (string) $this->route('domain');
            $definition = app(TableRegistry::class)->resolve($domain);

            // The `attr.*` columns of a category tab (spec 0439: or of a parent category page) are allowed too.
            if ($definition instanceof ProductCategoryScopable) {
                $definition->scopeToProductCategory($this->numericInput('productCategoryId'));
                $definition->scopeToProductCategoryBranch($this->numericInput('productCategoryBranchId'));
            }

            if ($definition instanceof FilterScopedAttributeColumns) {
                $advancedFilters = $this->input('advancedFilters');
                $definition->scopeAttributeColumnsForRows(is_array($advancedFilters) ? $advancedFilters : []);
            }

            $this->resolvedDefinition = $definition;
        }

        return $this->resolvedDefinition;
    }

    /**
     * A raw scope input coerced to int, read before `validated()` exists
     * (the definition is scoped while the rules are built).
     */
    private function numericInput(string $key): ?int
    {
        $value = $this->input($key);

        return is_numeric($value) ? (int) $value : null;
    }
}
