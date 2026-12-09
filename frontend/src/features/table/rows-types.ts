/**
 * Row-level request/response types for the generic table framework: SSRM rows
 * payload/response, Set Filter values, bulk-delete and saved filter views.
 * Split out of `types.ts` purely to keep that file under the engineering.md
 * §6 size budget — every existing consumer keeps importing from
 * `@/features/table/types`, which re-exports this module verbatim.
 */
import type { AdvancedFilterValues } from '@/features/table/advanced-filters/types'
import type { TableRow } from '@/features/table/types'

/** Sort item as serialized in the SSRM request body. */
export interface SsrmSortModelItem {
  colId: string
  sort: 'asc' | 'desc'
}

/**
 * Row-set scope narrowing a domain's rows/values/export requests to one
 * parent record (spec 0067 D-1, e.g. an Opportunity's Quotes panel). Distinct
 * from `TableConfigScope` (`use-table-config.ts`): that one selects a config
 * SHAPE and enters the config's query key; this one selects a ROW SET and
 * never enters any query key, because the config is identical scoped or not.
 */
export interface TableRowScope {
  opportunityId?: number
  /**
   * Row-set scope to one Contract's Offerta (spec 0095 D-8, the Contract
   * detail's Commesse tab): Contratto/Offerta are 1:1, so filtering on
   * `work_orders.quote_id` is a direct `where`, no join. A no-op for every
   * domain but `work-orders`.
   */
  quoteId?: number
  /**
   * Row-set scope to one Anagrafica (spec 0199, the registry detail's related
   * records tabs): the client's own Opportunita'/Offerte/Commesse/Task. A no-op
   * for every domain but `opportunities`, `quotes`, `work-orders`, `tasks`.
   */
  registryId?: number
  /** Row-set scope to one Referente (spec 0336); a no-op for every domain but `commission-configurations`. */
  referentId?: number
  /**
   * Row-set scope to one work order type (spec 0359 D-2): the "Commesse" page sends `processing`, so
   * project work orders live only under "Commesse di Progetto". Absent = every type, as before
   * (Contratto, Anagrafica). A no-op for every domain but `work-orders`.
   */
  workOrderType?: WorkOrderTypeScope
}

/** The work order types a row scope can narrow `work-orders` to (backend `App\Enums\WorkOrderType`). */
export type WorkOrderTypeScope = 'processing' | 'project'

/** SSRM rows request payload (AG Grid IServerSideGetRowsRequest subset). */
export interface TableRowsPayload {
  startRow: number
  endRow: number
  sortModel: SsrmSortModelItem[]
  filterModel: Record<string, unknown>
  /**
   * Global quick-search term (spec 0009). Applied server-side as a bound
   * OR-LIKE over the domain's `searchable` columns; omitted/empty ⇒ no search.
   */
  search?: string
  /**
   * Applied advanced filters (spec 0032), combined in AND with `filterModel`
   * and `search`. Omitted/empty ⇒ no advanced filter restricts the query.
   */
  advancedFilters?: AdvancedFilterValues
  /**
   * The selected Product Category tab (spec 0064, request-management only):
   * extends the row query with an EXISTS on that category's product lines and
   * widens the `sortModel`/`filterModel` colId allow-list to that category's
   * `attr.<code>` columns. Omitted/null ⇒ today's behavior (the "Tutte" tab),
   * and any `attr.*` colId/filter key is rejected server-side.
   */
  productCategoryId?: number | null
  /**
   * A ROOT Product Category tab (spec 0337): the rows of that category's whole branch. Mutually exclusive
   * with `productCategoryId`; carries the root's own `attr.*` columns.
   */
  productCategoryBranchId?: number | null
  /**
   * Row-set scope to one parent record (spec 0067 D-1, `TableRowScope`), e.g.
   * an Opportunity's Quotes panel. Sent only when the caller passes a
   * `rowScope` with a value; a no-op for every domain but `quotes`.
   */
  opportunityId?: number | null
  /** Row-set scope to one Contract's Offerta (spec 0095 D-8), same rule as above; a no-op for every domain but `work-orders`. */
  quoteId?: number | null
  /** Row-set scope to one Anagrafica (spec 0199), same rule as above. */
  registryId?: number | null
  /** Row-set scope to one Referente (spec 0336); a no-op for every domain but `commission-configurations`. */
  referentId?: number | null
  /** Row-set scope to one work order type (spec 0359 D-2), same rule as above; snake_case on the wire, per the spec contract. */
  work_order_type?: WorkOrderTypeScope | null
  /**
   * Server-side tree data (spec 0157 D-1): `true` requests the domain's tree
   * shape instead of the flat one. Omitted/`false` ⇒ today's flat behavior,
   * unchanged for every domain but `tasks`.
   */
  tree?: boolean
  /**
   * The expanded node's id, present only when `tree` is true AND the request
   * is for a level BELOW the root (AG Grid's own `groupKeys`, reduced to its
   * last entry — the immediate parent). Omitted at the root level, where
   * `tree=true` alone selects "roots only".
   */
  treeParentId?: number | null
  /**
   * Total already learned from block 0 for the same request signature (spec
   * 0178 D-1). Sent only with `startRow > 0`; the server then skips
   * `count()`/`aggregates()` and answers without `meta`. Never sent with
   * `startRow = 0`.
   */
  knownTotal?: number
  /**
   * Custom filter rules (spec 0158), sent in place of `filterModel`/
   * `advancedFilters` when a custom filter is the active one: the backend
   * ignores both (including advanced-filter defaults) whenever this key is
   * present and non-null. Omitted ⇒ today's behavior, unchanged.
   */
  customFilterRules?: FilterRules
  /**
   * Server-side Kanban column scope (spec 0164 D-2): restricts the rows to
   * one column, applied AFTER filters/advanced filters/search, like `tree`.
   * Allowed only for a domain that supports it (`supportsKanbanGroups()`,
   * today only `tasks`) and never together with `tree`/`treeParentId` — the
   * backend 422s both. Omitted ⇒ today's unscoped behavior, unchanged for
   * every domain.
   */
  kanbanGroup?: { by: 'status'; key: number } | { by: 'due'; key: string }
  /**
   * Server-side row grouping (spec 0197 D-4): ids of the grouped columns,
   * outermost first. Sent only for a domain whose config advertises
   * `row_grouping.enabled`, and only when the user grouped at least one
   * column; omitted ⇒ today's flat behavior.
   */
  rowGroupCols?: string[]
  /**
   * Keys of the already-expanded parent groups (one per level above the
   * requested one). Shorter than `rowGroupCols` ⇒ group level; same length ⇒
   * leaf rows. `__null__` stands for a missing value.
   */
  groupKeys?: string[]
}

/**
 * One group item of a grouped rows response (spec 0197 data_contract): `key`
 * is what the next request sends back in `groupKeys`, `label` what the user
 * reads, `aggregates` the aggfunc columns' totals for the group.
 */
export interface TableGroupItem {
  group: true
  column: string
  key: string
  /** Null for the missing-value group (key `__null__`): the grid shows its own localized label. */
  label: string | null
  child_count: number
  aggregates: Record<string, string | number>
}

/** Row-grouping config advertised by GET /tables/{domain}/columns (spec 0197). */
export interface TableRowGroupingConfig {
  enabled: boolean
  max_depth: number
  columns: string[]
}

/**
 * One condition of a custom filter rule set (spec 0158 D-1): `field` is a
 * filterable column id (server allow-list), `operator` one of the type-driven
 * set in `custom-filters/rule-types.ts` (the SAME map the backend uses), and
 * `value` shaped per operator (a scalar, a `[min, max]` pair, a string list,
 * or omitted for `blank`/`not_blank`/`today`/`this_week`/`this_month`).
 */
export interface FilterRule {
  field: string
  operator: string
  value?: unknown
}

/**
 * A custom filter's rule set: `(all of and) OR (any of or)`. Either group may
 * be empty; at least one rule must exist across both (enforced by the rule
 * builder's Zod schema and, authoritatively, the backend).
 */
export interface FilterRules {
  and: FilterRule[]
  or: FilterRule[]
}

/** Pagination metadata from the `paginatedResponse()` envelope. */
export interface RowsPaginationMeta {
  total: number
  offset: number
  limit: number
  total_pages: number
}

/**
 * Aggregate figures computed server-side over the WHOLE filtered result set
 * (not just the current page), keyed by an arbitrary aggregate name (e.g.
 * `estimated_minutes_total`, spec 0156 D-3). A domain with no `aggregates()`
 * override sends no `meta` at all — see `TableRowsResponse.meta`.
 */
export type TableRowsAggregates = Record<string, number>

/** Response of POST /tables/{domain}/rows (`paginatedResponse()` envelope). */
export interface TableRowsResponse {
  items: TableRow[]
  export_link: string | null
  pagination: RowsPaginationMeta
  /**
   * Present only for a domain overriding `TableDefinition::aggregates()`
   * (spec 0156 D-3); absent for every other domain, unchanged.
   */
  meta?: { aggregates: TableRowsAggregates }
}

/**
 * POST /tables/{domain}/values request payload: distinct values for one
 * column's Set Filter, server-side and Excel-like (0004). `filterModel`
 * carries the filters currently active on the OTHER columns; the backend
 * ignores an entry for `columnId` itself.
 */
export interface TableColumnValuesPayload {
  columnId: string
  search?: string
  limit?: number
  filterModel?: Record<string, unknown>
  /**
   * The selected Product Category tab (spec 0064, request-management only):
   * required by the backend when `columnId` is an `attr.<code>` set filter,
   * so it can resolve that column against the category's effective
   * attributes. Omitted for every native/`custom.*` column.
   */
  productCategoryId?: number | null
  /** A ROOT Product Category tab (spec 0337), same rule as in the rows payload. */
  productCategoryBranchId?: number | null
  /** Row-set scope to one parent record (spec 0067 D-1), same rule as above. */
  opportunityId?: number | null
  /** Row-set scope to one Contract's Offerta (spec 0095 D-8), same rule as above. */
  quoteId?: number | null
  /** Row-set scope to one Anagrafica (spec 0199), same rule as above. */
  registryId?: number | null
  /** Row-set scope to one Referente (spec 0336); a no-op for every domain but `commission-configurations`. */
  referentId?: number | null
}

/** Response of POST /tables/{domain}/values (envelope `data`). */
export interface TableColumnValuesResponse {
  /**
   * The distinct values offered by the Set Filter. A `null` entry is AG Grid's
   * own blank option (rendered "(Vuoti)"): the backend emits it when the column
   * holds empty cells, and sends it back unchanged inside the filter model.
   */
  values: (string | null)[]
  hasMore: boolean
}

/** Why a single row was skipped by a bulk-delete request. */
export type BulkDeleteFailureReason = 'forbidden' | 'guarded' | 'not_found'

/** One row that could not be deleted, with the reason it was skipped. */
export interface BulkDeleteFailure {
  id: number
  reason: BulkDeleteFailureReason
}

/** Response of POST /tables/{domain}/bulk-delete (envelope `data`). */
export interface BulkDeleteResult {
  deleted: number
  failed: BulkDeleteFailure[]
}

/**
 * Visibility of a saved filter view (spec 0007). A `private` view is visible
 * only to its owner; a `shared` view is visible/appliable by every user who
 * can view the domain's table; a `users` view only by its recipients
 * (spec 0455).
 */
export type FilterViewVisibility = 'private' | 'shared' | 'users'

/** A person a `users` filter view is shared with (spec 0455). */
export interface FilterViewRecipient {
  id: number
  name: string
}

/**
 * A saved filter view (`TableFilterViewResource`), returned by
 * GET/POST/PUT /tables/{domain}/filter-views. `owned` mirrors
 * `view.user_id === auth id`. `owner_name` is present only when the view is
 * shared and NOT owned by the actor (so the UI can show "shared by X"); `null`
 * otherwise. Never carries owner email/PII, display name only.
 */
export interface TableFilterView {
  id: number
  name: string
  filters: Record<string, unknown>
  /**
   * Advanced filters (spec 0032) captured by this view, keyed like
   * `TableConfig.appliedAdvancedFilters`. Always present (`{}` when the view
   * predates this field or was saved with none) — mirrors the backend
   * resource, which never omits the key.
   */
  advanced_filters: AdvancedFilterValues
  visibility: FilterViewVisibility
  owned: boolean
  owner_name: string | null
  /** Spec 0455 D-7: the recipients of a `users` view, only for its owner (`[]` otherwise). */
  recipients: FilterViewRecipient[]
  /**
   * Custom filter rules (spec 0158 D-1): present and non-null ⇒ this view IS
   * a "custom filter" (`filters`/`advanced_filters` are then saved empty).
   * The backend drops any rule whose field is no longer filterable/usable on
   * read, and reports `null` once none remain.
   */
  rules: FilterRules | null
  /** Whether the actor has starred this view (spec 0158 D-4). */
  is_favorite: boolean
}

/** Body sent to create/update a saved filter view. */
export interface FilterViewInput {
  name: string
  filters: Record<string, unknown>
  /** Advanced filters (spec 0032) applied at save time; omitted ⇒ none. */
  advancedFilters?: AdvancedFilterValues
  visibility: FilterViewVisibility
  /** Spec 0455: required with `visibility: 'users'`, ignored otherwise. */
  recipient_ids?: number[]
  /** Custom filter rules (spec 0158 D-1); omitted/null ⇒ a plain saved view. */
  rules?: FilterRules | null
}
