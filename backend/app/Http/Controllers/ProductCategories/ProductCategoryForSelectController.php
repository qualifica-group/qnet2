<?php

namespace App\Http\Controllers\ProductCategories;

use App\Http\Controllers\Abstract\BaseApiController;
use App\Http\Requests\ProductCategories\ProductCategoryForSelectRequest;
use App\Http\Resources\ProductCategoryForSelectResource;
use App\Services\ProductCategories\ProductCategoryForSelectResolver;
use App\Tables\Shared\PresetListFilters;
use Illuminate\Http\JsonResponse;
use Throwable;

/**
 * GET /api/product-categories/for-select — minimal, searchable, paginated
 * product-category list feeding entity-backed selects (spec 0023, ADR 0011
 * the for-select standard), mirroring SourceForSelectController.
 *
 * Thin invokable controller: validation
 * (ProductCategoryForSelectRequest), Resolver call, paginated response.
 * No permission gate beyond `auth:sanctum` (ADR 0011, amended
 * 2026-07-31): option lists feed forms whose actor may legitimately
 * lack browse rights on the source module.
 *
 * @see ProductCategoryForSelectResolver::resolve
 */
class ProductCategoryForSelectController extends BaseApiController
{
    public function __construct(
        private readonly ProductCategoryForSelectResolver $resolver,
        private readonly PresetListFilters $presets,
    ) {}

    public function __invoke(ProductCategoryForSelectRequest $request): JsonResponse
    {
        try {
            $result = $this->resolver->resolve($request->toData(), $this->parentBranchIds($request));

            return $this->paginatedResponse(
                ProductCategoryForSelectResource::collection($result->items),
                $result->total,
                $result->offset,
                $result->limit,
            );
        } catch (Throwable $exception) {
            return $this->handleControllerException($exception, __FUNCTION__);
        }
    }

    /**
     * The branches of the picked parent category roots (the sub-category
     * filter); null when the request names none or they narrow nothing.
     *
     * @return array<int, int>|null
     */
    private function parentBranchIds(ProductCategoryForSelectRequest $request): ?array
    {
        $roots = $request->parentCategoryRoots();
        $module = $request->actorRootsModule();

        return $roots === null || $module === null ? null : $this->presets->branchIds($roots, $request->user(), $module);
    }
}
