<?php

namespace App\Http\Controllers\Table;

use App\Enums\WorkOrderType;
use App\Http\Controllers\Abstract\BaseApiController;
use App\Http\Controllers\Table\Concerns\ScopesTableDefinitions;
use App\Http\Requests\Table\BulkDeleteTableRequest;
use App\Http\Requests\Table\TableColumnsRequest;
use App\Http\Requests\Table\TableFilterStateRequest;
use App\Http\Requests\Table\TablePreferencesRequest;
use App\Http\Requests\Table\TableRowsRequest;
use App\Http\Requests\Table\TableStateResetRequest;
use App\Http\Requests\Table\TableValuesRequest;
use App\Http\Requests\Table\UpdateTableCellRequest;
use App\Http\Resources\TableRowResource;
use App\Models\User;
use App\Services\TableBulkDeleteService;
use App\Services\TableCellUpdateService;
use App\Services\TableFilterStateService;
use App\Services\TableLargeValueColumnsService;
use App\Services\TablePreferenceService;
use App\Services\TableService;
use App\Support\Cache\AggregateCache;
use App\Tables\CategoryTabs\CategoryTabStateScope;
use App\Tables\CategoryTabs\FilterScopedAttributeColumns;
use App\Tables\TableDefinition;
use App\Tables\TableRegistry;
use App\Tables\WorkOrders\QuoteScopedTableDefinition;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Gate;
use Throwable;

/**
 * Generic, domain-driven Table endpoints (AG Grid SSRM).
 *
 * One pair of endpoints serves every domain. Thin controller: no business
 * logic, no queries. Both endpoints resolve the TableDefinition for the
 * {domain} route segment (unknown → 404), enforce the definition's viewAny
 * server-side (deny → 403) and delegate to TableService.
 *
 * @see TableService
 * @see docs/api/0002-generic-tables.md
 */
class TableController extends BaseApiController
{
    use ScopesTableDefinitions;

    public function __construct(
        private readonly TableRegistry $registry,
        private readonly TableService $service,
        private readonly TablePreferenceService $preferences,
        private readonly TableFilterStateService $filters,
        private readonly TableBulkDeleteService $bulkDelete,
        private readonly TableCellUpdateService $cellUpdate,
        private readonly AggregateCache $aggregateCache,
        private readonly TableLargeValueColumnsService $largeColumns,
    ) {}

    /**
     * GET /api/tables/{domain}/columns — resolved table schema for the actor,
     * with their saved column preferences (order/width/visibility) merged in.
     * `product_category_id` (spec 0064) narrows `request-management`'s
     * response to that category's `attr.*` columns (restored by the user
     * directive 2026-08-31); absent for every other domain, and for
     * `request-management` itself with no category (D-3). `opportunity_id` (spec 0067) scopes `quotes`' ROWS to one
     * Opportunity; this response's SHAPE never changes (D-1/AC-009).
     */
    public function columns(TableColumnsRequest $request, string $domain): JsonResponse
    {
        try {
            $definition = $this->registry->resolve($domain); // 404 if unknown

            /** @var User $actor */
            $actor = $request->user();
            $this->authorizeViewAny($definition->authorizeViewAny($actor));
            $scope = CategoryTabStateScope::for($definition, $request->productCategoryId(), $request->productCategoryBranchId());
            $this->scopeToProductCategory($definition, $request->productCategoryId(), $request->productCategoryBranchId());
            $largeIds = $this->largeColumns->ids($definition, $actor, [$request->productCategoryId(), $request->productCategoryBranchId()]);
            $this->scopeToOpportunity($definition, $request->opportunityId());
            $this->scopeToQuote($definition, $request->quoteId());
            $this->scopeToRegistry($definition, $request->registryId());
            $this->scopeAttributeColumnsForConfig($definition, $actor, $request->attributeColumnsFromFilters(), $scope);

            return $this->ok($this->resolvedConfig($definition, $actor, $largeIds, $scope));
        } catch (Throwable $exception) {
            return $this->handleControllerException($exception, __FUNCTION__);
        }
    }

    /**
     * POST /api/tables/{domain}/preferences — upsert the current user's column
     * layout for {domain}. Self-scoped (always auth user; the client never sends
     * a user_id). Returns the freshly merged config. See ADR-0004.
     *
     * `product_category_id`/`product_category_branch_id` name the category tab
     * the layout is saved for (spec 0452, `CategoryTabStateScope`) and select
     * the SHAPE of the RETURNED config, so the client refreshes its per-tab
     * cache entry with a config that still carries that tab's `attr.*` columns.
     * `defaultColumnLayout()` stays the unscoped union either way.
     */
    public function savePreferences(TablePreferencesRequest $request, string $domain): JsonResponse
    {
        try {
            $definition = $this->registry->resolve($domain); // 404 if unknown

            /** @var User $actor */
            $actor = $request->user();
            $this->authorizeViewAny($definition->authorizeViewAny($actor));

            $scope = CategoryTabStateScope::for($definition, $request->productCategoryId(), $request->productCategoryBranchId());
            $this->preferences->save($definition, $actor, $request->columnsState(), $scope);
            $this->scopeToProductCategory($definition, $request->productCategoryId(), $request->productCategoryBranchId());
            $largeIds = $this->largeColumns->ids($definition, $actor, [$request->productCategoryId(), $request->productCategoryBranchId()]);
            $this->scopeAttributeColumnsForConfig($definition, $actor, $request->attributeColumnsFromFilters(), $scope);

            return $this->ok($this->resolvedConfig($definition, $actor, $largeIds, $scope), 'Preferences saved');
        } catch (Throwable $exception) {
            return $this->handleControllerException($exception, __FUNCTION__);
        }
    }

    /**
     * DELETE /api/tables/{domain}/preferences — reset the current user's layout
     * for {domain} to the PHP default (explicit user action; nothing else clears
     * preferences); on a grid with category tabs, only the tab the query names
     * (spec 0452). See ADR-0004.
     */
    public function resetPreferences(TableStateResetRequest $request, string $domain): JsonResponse
    {
        try {
            $definition = $this->registry->resolve($domain); // 404 if unknown

            /** @var User $actor */
            $actor = $request->user();
            $this->authorizeViewAny($definition->authorizeViewAny($actor));

            $this->preferences->reset($definition, $actor, CategoryTabStateScope::for($definition, $request->productCategoryId(), $request->productCategoryBranchId()));

            return $this->noContent();
        } catch (Throwable $exception) {
            return $this->handleControllerException($exception, __FUNCTION__);
        }
    }

    /**
     * POST /api/tables/{domain}/filters — upsert the current user's applied
     * filterModel for {domain} so filters survive a reload. Self-scoped (always
     * auth user). An empty model clears the saved state. Returns the merged config.
     *
     * The two category scopes are independent and BOTH apply here (spec 0064):
     * the union widens the persistable allow-list (D-4), while the tab
     * (`product_category_id`/`product_category_branch_id`) is where the filters
     * are saved (spec 0452) and selects the SHAPE of the RETURNED config, so the
     * client's per-tab cache entry keeps that tab's `attr.*` columns.
     */
    public function saveFilters(TableFilterStateRequest $request, string $domain): JsonResponse
    {
        try {
            $definition = $this->registry->resolve($domain); // 404 if unknown

            /** @var User $actor */
            $actor = $request->user();
            $this->authorizeViewAny($definition->authorizeViewAny($actor));
            $this->scopeToAllProductCategories($definition);

            $scope = CategoryTabStateScope::for($definition, $request->productCategoryId(), $request->productCategoryBranchId());
            $this->filters->save($definition, $actor, $scope, $request->filterModel(), $request->advancedFilters());
            $this->scopeToProductCategory($definition, $request->productCategoryId(), $request->productCategoryBranchId());
            $largeIds = $this->largeColumns->ids($definition, $actor, [$request->productCategoryId(), $request->productCategoryBranchId()]);
            $this->scopeAttributeColumnsForConfig($definition, $actor, $request->attributeColumnsFromFilters(), $scope);

            return $this->ok($this->resolvedConfig($definition, $actor, $largeIds, $scope), 'Filters saved');
        } catch (Throwable $exception) {
            return $this->handleControllerException($exception, __FUNCTION__);
        }
    }

    /**
     * DELETE /api/tables/{domain}/filters — reset the current user's saved filters
     * for {domain} (explicit user action; nothing else clears them); on a grid
     * with category tabs, only the tab the query names (spec 0452).
     */
    public function resetFilters(TableStateResetRequest $request, string $domain): JsonResponse
    {
        try {
            $definition = $this->registry->resolve($domain); // 404 if unknown

            /** @var User $actor */
            $actor = $request->user();
            $this->authorizeViewAny($definition->authorizeViewAny($actor));

            $this->filters->reset($definition, $actor, CategoryTabStateScope::for($definition, $request->productCategoryId(), $request->productCategoryBranchId()));

            return $this->noContent();
        } catch (Throwable $exception) {
            return $this->handleControllerException($exception, __FUNCTION__);
        }
    }

    /**
     * Resolve the definition's default config and merge the actor's preferences
     * (column layout), saved filter state and the columns with too many values
     * for a checklist. `$scope` is the category tab the saved state belongs to.
     *
     * @param  list<string>  $largeIds
     * @return array<string, mixed>
     */
    private function resolvedConfig(TableDefinition $definition, User $actor, array $largeIds, string $scope): array
    {
        $config = $this->preferences->applyTo(
            $definition->resolveConfig($actor),
            $definition,
            $actor,
            $scope,
        );

        return $this->largeColumns->markColumns($this->filters->applyTo($config, $definition, $actor, $scope), $largeIds);
    }

    /**
     * POST /api/tables/{domain}/rows — SSRM page of rows + total (paginated).
     * `productCategoryId` (spec 0064) scopes `request-management` to that
     * category's rows (D-2 EXISTS on the row's product lines) and its
     * `attr.*` columns; every other domain, and this one with no category,
     * ignores it. `opportunityId` (spec 0067) scopes
     * `quotes` to one Opportunity's Offerte, in AND with every other filter/search/advanced filter (D-6);
     * every other domain, and this one with no value, ignores it (AC-002,
     * AC-011). `tree`/`treeParentId` (spec 0157, D-1) scope `tasks` to root
     * rows or one parent's direct children; `treeParentId` is 403 when the
     * parent is not visible to the actor (authorizeTreeParent() below) — a
     * no-op for every other domain (TableRowsRequest 422s the keys there).
     */
    public function rows(TableRowsRequest $request, string $domain): JsonResponse
    {
        try {
            $definition = $this->registry->resolve($domain); // 404 if unknown

            /** @var User $actor */
            $actor = $request->user();
            $this->authorizeViewAny($definition->authorizeViewAny($actor));

            $payload = $request->validated();
            $productCategoryId = $payload['productCategoryId'] ?? null;
            $branchId = $payload['productCategoryBranchId'] ?? null;
            $this->scopeToProductCategory($definition, $productCategoryId === null ? null : (int) $productCategoryId, $branchId === null ? null : (int) $branchId);
            $opportunityId = $payload['opportunityId'] ?? null;
            $this->scopeToOpportunity($definition, $opportunityId === null ? null : (int) $opportunityId);
            $quoteId = $payload['quoteId'] ?? null;
            $this->scopeToQuote($definition, $quoteId === null ? null : (int) $quoteId);
            $registryId = $payload['registryId'] ?? null;
            $this->scopeToRegistry($definition, $registryId === null ? null : (int) $registryId);
            $referentId = $payload['referentId'] ?? null;
            $this->scopeToReferent($definition, $referentId === null ? null : (int) $referentId);
            if ($definition instanceof QuoteScopedTableDefinition) {
                $definition->scopeToWorkOrderType(WorkOrderType::tryFrom((string) ($payload['work_order_type'] ?? '')));
            }
            if ($definition instanceof FilterScopedAttributeColumns) {
                $definition->scopeAttributeColumnsForRows($payload['advancedFilters'] ?? []);
            }
            $this->authorizeTreeParent($definition, $actor, $payload['treeParentId'] ?? null);

            $result = $this->service->rows($definition, $actor, $payload);

            return $this->paginatedResponse(
                items: TableRowResource::collection($result->items),
                total: $result->total,
                offset: $result->offset,
                limit: $result->limit,
                meta: $result->aggregates === [] ? null : ['aggregates' => $result->aggregates],
            );
        } catch (Throwable $exception) {
            return $this->handleControllerException($exception, __FUNCTION__);
        }
    }

    /**
     * PATCH /api/tables/{domain}/rows/{row} — inline cell edit (spec 0053).
     * {row} is a plain STRING (never route-model-bound): a route segment is
     * always a string, and some domains' primary key is not numeric (e.g.
     * `notifications`, a uuid, spec 0150) — typing it `int` here made Laravel
     * throw a TypeError while binding the route action's arguments, BEFORE
     * this method's own try/catch ever ran (an uncaught 500, bypassing the
     * envelope). The row is resolved from the domain's OWN baseQuery() by
     * TableCellUpdateService (D-5), so a row outside the domain's scope 404s
     * without ever reaching the model. Every other guard (column allow-list,
     * per-field DB permission, value validation) lives in that service,
     * against the REAL row.
     */
    public function updateRow(UpdateTableCellRequest $request, string $domain, string $row): JsonResponse
    {
        try {
            $definition = $this->registry->resolve($domain); // 404 if unknown

            /** @var User $actor */
            $actor = $request->user();
            $this->authorizeViewAny($definition->authorizeViewAny($actor));
            // Spec 0382 D-11: the tab decides which positions a team cell
            // holds, and the returned row is mapped as that tab shows it.
            $this->scopeToProductCategory($definition, $request->productCategoryId(), $request->productCategoryBranchId());

            $updated = $this->cellUpdate->update(
                $definition,
                $actor,
                $row,
                $request->validated('column'),
                $request->validated('value'),
                $request->validated('note'),
            );

            return $this->ok(new TableRowResource($updated), 'Row updated');
        } catch (Throwable $exception) {
            return $this->handleControllerException($exception, __FUNCTION__);
        }
    }

    /**
     * POST /api/tables/{domain}/values — distinct values for a single column
     * (Excel-like set filter), scoped by the filters active on every OTHER
     * column (the target column never auto-restricts its own list).
     * `productCategoryId` (spec 0064) is required to resolve an `attr.*`
     * `columnId` for `request-management` (validated by TableValuesRequest).
     * `opportunityId` (spec 0067) scopes `quotes`' distinct values to one
     * Opportunity's Offerte.
     */
    public function values(TableValuesRequest $request, string $domain): JsonResponse
    {
        try {
            $definition = $this->registry->resolve($domain); // 404 if unknown

            /** @var User $actor */
            $actor = $request->user();
            $this->authorizeViewAny($definition->authorizeViewAny($actor));

            $payload = $request->payload();
            $this->scopeToProductCategory($definition, $payload['productCategoryId'], $payload['productCategoryBranchId']);
            $this->scopeToOpportunity($definition, $payload['opportunityId']);
            $this->scopeToQuote($definition, $payload['quoteId']);
            $this->scopeToRegistry($definition, $payload['registryId']);
            $this->scopeToReferent($definition, $payload['referentId']);

            if ($definition instanceof FilterScopedAttributeColumns) {
                $definition->scopeAttributeColumnsForValues();
            }

            // Per actor always: grid visibility rules are evaluated per user (spec
            // 0178, D-5). The column id goes into the hash too: an `attr.*` id is
            // user-defined and could push the key past the store's 255 chars. The
            // locale is part of the key: some columns list translated labels.
            $key = "values:user:{$actor->getKey()}:{$domain}:".app()->getLocale().':'.sha1((string) json_encode($payload));

            $data = $this->aggregateCache->remember($key, function () use ($definition, $actor, $payload): array {
                $result = $this->service->distinctValues(
                    $definition,
                    $actor,
                    $payload['columnId'],
                    $payload['search'],
                    $payload['filterModel'],
                    $payload['limit'],
                );

                return ['values' => $result->values, 'hasMore' => $result->hasMore];
            }, $actor);

            return $this->ok($data);
        } catch (Throwable $exception) {
            return $this->handleControllerException($exception, __FUNCTION__);
        }
    }

    /**
     * POST /api/tables/{domain}/bulk-delete — best-effort delete of many rows
     * by id. Baseline authorization mirrors rows/columns (the definition's
     * viewAny); the per-row 'delete' ability and domain delete guards (e.g.
     * the last-super-admin guard) are enforced PER ID by TableBulkDeleteService,
     * never fatal to the rest of the batch — see the DTO/response shape in
     * BulkDeleteResult.
     */
    public function bulkDelete(BulkDeleteTableRequest $request, string $domain): JsonResponse
    {
        try {
            $definition = $this->registry->resolve($domain); // 404 if unknown

            /** @var User $actor */
            $actor = $request->user();
            $this->authorizeViewAny($definition->authorizeViewAny($actor));

            $result = $this->bulkDelete->delete($definition, $actor, $request->ids());

            return $this->ok([
                'deleted' => $result->deleted,
                'failed' => $result->failed,
            ], 'Bulk delete completed');
        } catch (Throwable $exception) {
            return $this->handleControllerException($exception, __FUNCTION__);
        }
    }

    /**
     * Spec 0374, D-2: when the page asks for it, the `attr.*` columns of the
     * config follow the category of the actor's effective filters (saved over
     * defaults). Without the flag the config carries none. Called AFTER any
     * write so the config reflects what was just saved.
     */
    private function scopeAttributeColumnsForConfig(TableDefinition $definition, User $actor, bool $fromFilters, string $scope): void
    {
        if ($definition instanceof FilterScopedAttributeColumns) {
            $definition->scopeAttributeColumnsForConfig(
                $fromFilters ? $this->filters->effectiveAdvancedFilters($definition, $actor, $scope) : [],
            );
        }
    }

    /**
     * Single enforcement point: deny → AuthorizationException → 403.
     *
     * @throws AuthorizationException
     */
    private function authorizeViewAny(bool $allowed): void
    {
        Gate::allowIf($allowed);
    }

    /**
     * Spec 0157, D-1: 403 when `treeParentId` names a row the actor cannot
     * see. Existence is already guaranteed by `TableRowsRequest`'s
     * `Rule::exists` (422 otherwise, before this ever runs); this is the
     * visibility boundary, the SAME 'view' Policy ability every domain's
     * actionsFor() already checks per row. A no-op without `treeParentId`
     * (AC-002: Analitica untouched) and for a domain without tree support
     * (the key alone already 422s there, so this is never reached).
     */
    private function authorizeTreeParent(TableDefinition $definition, User $actor, ?int $parentId): void
    {
        if ($parentId === null) {
            return;
        }

        $modelClass = $definition->modelClass();
        /** @var Model|null $parent */
        $parent = $modelClass::query()->find($parentId);

        if ($parent !== null) {
            Gate::forUser($actor)->authorize('view', $parent);
        }
    }
}
