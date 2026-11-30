<?php

namespace App\Http\Requests\ProductCategories;

use App\DataObjects\Shared\ForSelectQuery;
use App\Enums\CategoryUsageArea;
use App\Http\Controllers\Abstract\BaseApiController;
use App\Tables\Shared\ParentCategoryListModule;
use App\Tables\Shared\PresetListFilters;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validates the query for GET /api/product-categories/for-select (ADR 0011),
 * mirroring SourceForSelectRequest. `business_function_id` (spec 0040
 * amendment rev.3, optional): scopes the results to categories whose
 * EFFECTIVE business function matches — additive/retrocompatible, absent by
 * default. `root_category_id` (spec 0077, optional): scopes the results to
 * the subtree of that branch root (INV-1) — same additive/retrocompatible
 * shape. `include_inactive` (spec 0208 D-7, optional): lifts the default
 * exclusion of effectively inactive categories (used by the grid filters).
 * `parent_category_roots` + `actor_roots` (user request 2026-11-30, the
 * sub-category filter of the list pages): only the categories under those
 * parent category roots, clamped to the actor's roots in that module exactly
 * like the rows (PresetListFilters::branchIds()).
 *
 * Authorization is intentionally NOT handled here (it stays in the controller
 * via authorize('viewAny', ProductCategory::class)). Pagination bounds mirror
 * BaseApiController::validateRequest (offset >= 0, 1 <= limit <= MAX_LIMIT).
 */
class ProductCategoryForSelectRequest extends FormRequest
{
    public function authorize(): bool
    {
        // Authorization handled in the controller via the ProductCategoryPolicy.
        return true;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        $maxLimit = BaseApiController::MAX_LIMIT;

        return [
            'search' => ['nullable', 'string', 'max:255'],
            'offset' => ['sometimes', 'integer', 'min:0'],
            'limit' => ['sometimes', 'integer', 'min:1', "max:{$maxLimit}"],
            'ids' => ['sometimes', 'array'],
            'ids.*' => ['integer'],
            'business_function_id' => ['sometimes', 'nullable', 'integer', 'exists:business_functions,id'],
            'root_category_id' => ['sometimes', 'nullable', 'integer', 'exists:product_categories,id'],
            'include_inactive' => ['sometimes', 'boolean'],
            // Spec 0389 rev.2: only the categories used in that module.
            'usage_area' => ['sometimes', Rule::enum(CategoryUsageArea::class)->except(CategoryUsageArea::All)],
            PresetListFilters::PARENT_ROOTS_PARAM => ['sometimes', 'string', 'max:2000', 'regex:/^\d+(,\d+)*$/'],
            PresetListFilters::ACTOR_ROOTS_PARAM => ['required_with:'.PresetListFilters::PARENT_ROOTS_PARAM, Rule::enum(ParentCategoryListModule::class)],
        ];
    }

    /**
     * The parent category roots the list is narrowed to; null = no narrowing.
     *
     * @return array<int, int>|null
     */
    public function parentCategoryRoots(): ?array
    {
        $roots = $this->validated(PresetListFilters::PARENT_ROOTS_PARAM);

        return is_string($roots) ? array_map(intval(...), explode(',', $roots)) : null;
    }

    public function actorRootsModule(): ?ParentCategoryListModule
    {
        $module = $this->validated(PresetListFilters::ACTOR_ROOTS_PARAM);

        return is_string($module) ? ParentCategoryListModule::from($module) : null;
    }

    /**
     * The validated query as a typed DTO (no magic array crosses into the
     * Service — see standards/architecture.md → Data Transfer Objects).
     */
    public function toData(): ForSelectQuery
    {
        /** @var array<string, mixed> $validated */
        $validated = $this->validated();

        return ForSelectQuery::fromValidated($validated);
    }
}
