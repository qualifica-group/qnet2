import type { AxiosRequestConfig } from 'axios'
import { apiClient } from '@/api/client'
import type { ApiResponse } from '@/api/types'
import type {
  BulkDeleteResult,
  ColumnPreferenceInput,
  TableColumnValuesPayload,
  TableColumnValuesResponse,
  TableConfig,
  TableRow,
  TableRowsPayload,
  TableRowsResponse,
} from '@/features/table/types'
import type { AdvancedFilterValues } from '@/features/table/advanced-filters/types'

/**
 * The category tab a config is built for: an id is one category, `branchId` a
 * parent-category tab (spec 0337), which shows that parent's `attr.*` columns, and
 * `attributeColumnsFromFilters` asks for the `attr.*` columns of the category the saved filters select (spec 0374).
 */
export type TableConfigTab = number | { branchId: number } | { attributeColumnsFromFilters: true }

/**
 * Fetches a domain's table schema (columns, filters, action catalog, defaults).
 * Wrapped in the standard `ok()` envelope → config lives in `data`.
 * One endpoint serves every domain; the `{domain}` segment selects the schema.
 *
 * `tab` (spec 0064) is sent as a query parameter only when given; every other
 * domain never passes it and sees no change.
 */
export async function fetchTableConfig(
  domain: string,
  tab?: TableConfigTab,
): Promise<TableConfig> {
  const { data } = await apiClient.get<ApiResponse<TableConfig>>(
    `/tables/${domain}/columns`,
    tab != null ? { params: categoryTabBody(tab) } : undefined,
  )
  return data.data
}

/**
 * Fetches a block of rows for the Server-Side Row Model of a given domain. Uses
 * POST because the SSRM payload (sort/filter models) is nested. Returns the
 * `paginatedResponse()` envelope directly (items + pagination), not wrapped in
 * `data`.
 */
export async function fetchTableRows(
  domain: string,
  payload: TableRowsPayload,
): Promise<TableRowsResponse> {
  const { data } = await apiClient.post<TableRowsResponse>(
    `/tables/${domain}/rows`,
    payload,
  )
  return data
}

/**
 * The category tab the config endpoints carry (spec 0064), omitted
 * entirely when there is none so every other domain's body is unchanged. It
 * selects the SHAPE of the config they return, which the caller writes
 * straight into its per-tab cache entry; on the grid with category tabs it is
 * also the tab the layout and the filters are saved for (spec 0452).
 */
function categoryTabBody(tab?: TableConfigTab): {
  product_category_id?: number
  product_category_branch_id?: number
  attribute_columns_from_filters?: 1
} {
  if (tab == null) return {}
  if (typeof tab === 'number') return { product_category_id: tab }
  // A number, not `true`: the config GET sends it in the query string and Laravel's `boolean` rejects "true".
  return 'branchId' in tab ? { product_category_branch_id: tab.branchId } : { attribute_columns_from_filters: 1 }
}

/** Extra `delete` arguments for a reset: the tab as query parameters, none without one. */
function resetRequestArgs(tab?: TableConfigTab): [] | [AxiosRequestConfig] {
  return tab == null ? [] : [{ params: categoryTabBody(tab) }]
}

/**
 * Request config for a save sent while the page is unloading (reload, tab
 * close). The browser cancels an ordinary XHR on unload, so the request goes
 * through axios' fetch adapter with `keepalive`, which lets it outlive the page
 * while still passing through the client interceptors (Bearer token, locale).
 * `sendBeacon` is not an option: it cannot carry the Authorization header.
 */
const UNLOAD_SAFE_REQUEST: AxiosRequestConfig = { adapter: 'fetch', fetchOptions: { keepalive: true } }

/** Options shared by the layout/filter writes. */
export interface TableSaveOptions {
  /** Send with `keepalive` so the save survives a page unload. */
  keepalive?: boolean
}

/** Extra `post` arguments for a save: none for an ordinary one, so its call stays unchanged. */
function saveRequestArgs(options?: TableSaveOptions): [] | [AxiosRequestConfig] {
  return options?.keepalive ? [UNLOAD_SAFE_REQUEST] : []
}

/**
 * Persists the current user's column layout (order/width/visibility) for a
 * domain. Self-scoped server-side (the user_id is never sent). Returns the
 * freshly merged config so the cache can stay in sync. See 0003.
 *
 * `tab` must be the tab the layout was edited from, so the returned config
 * still carries its `attr.*` columns instead of the unscoped "Tutte" shape.
 */
export async function saveTablePreferences(
  domain: string,
  columns: ColumnPreferenceInput[],
  tab?: TableConfigTab,
  options?: TableSaveOptions,
): Promise<TableConfig> {
  const { data } = await apiClient.post<ApiResponse<TableConfig>>(
    `/tables/${domain}/preferences`,
    { columns, ...categoryTabBody(tab) },
    ...saveRequestArgs(options),
  )
  return data.data
}

/**
 * Resets the current user's column layout for a domain to the PHP default by
 * deleting the saved row (explicit user action; nothing else clears it). See
 * 0003. `tab` limits the reset to that category tab (spec 0452).
 */
export async function resetTablePreferences(domain: string, tab?: TableConfigTab): Promise<void> {
  await apiClient.delete(`/tables/${domain}/preferences`, ...resetRequestArgs(tab))
}

/** Body accepted by `PATCH /tables/{domain}/rows/{row}` (spec 0053, `note` added by spec 0054 D-5). */
export interface UpdateTableCellPayload {
  column: string
  /**
   * A scalar, or — for a `multiselect` column — the whole id collection that
   * replaces the current one, or — for a multiselect `enum` attribute — the
   * whole list of option codes, or — for a `product_lines` column (spec 0075) —
   * the whole collection of id pairs, or — for an `offer_lines` column (user
   * directive 2026-09-07) — the whole collection of quote-line rows, whose
   * fields are numbers but not all ids (`quantity`, `unit_price`) and whose
   * `vat_rate_id`/`sort_order` may be null.
   */
  value: string | number | boolean | null | number[] | string[] | Record<string, number>[] | Record<string, number | null>[]
  /** Only for columns whose picked value requires one (e.g. a workflow status); omitted otherwise. */
  note?: string
  /** The category tab the cell was edited in (spec 0406 D-5); omitted when there is none. */
  product_category_id?: number
  product_category_branch_id?: number
}

/** The category tab of a grid, as the cell PATCH carries it (spec 0406 D-5). */
export interface CellEditTab {
  productCategoryId?: number
  productCategoryBranchId?: number
}

/**
 * Persists a single inline cell edit (spec 0053). Returns the whole row,
 * re-mapped by the same server-side shape as `fetchTableRows` (derived
 * columns and `updated_at` included), so the caller replaces the grid's row
 * wholesale (`node.setData`) instead of patching just the edited field.
 */
export async function updateTableCell(
  domain: string,
  rowId: number,
  payload: UpdateTableCellPayload,
): Promise<TableRow> {
  const { data } = await apiClient.patch<ApiResponse<TableRow>>(
    `/tables/${domain}/rows/${rowId}`,
    payload,
  )
  return data.data
}

/** Body accepted by `POST /tables/{domain}/filters` (spec 0032: either key, or both). */
export interface SaveTableFiltersPayload {
  filterModel?: Record<string, unknown>
  advancedFilters?: AdvancedFilterValues
}

/**
 * Persists the current user's applied AG Grid filterModel and/or advanced
 * filters for a domain, so they survive a reload. Self-scoped server-side
 * (the user_id is never sent); each key is upserted independently — omitting
 * one leaves it unchanged. Returns the freshly merged config so the cache can
 * stay in sync.
 *
 * `tab` carries the same meaning as in `saveTablePreferences`.
 */
export async function saveTableFilters(
  domain: string,
  payload: SaveTableFiltersPayload,
  tab?: TableConfigTab,
  options?: TableSaveOptions,
): Promise<TableConfig> {
  const { data } = await apiClient.post<ApiResponse<TableConfig>>(
    `/tables/${domain}/filters`,
    { ...payload, ...categoryTabBody(tab) },
    ...saveRequestArgs(options),
  )
  return data.data
}

/**
 * Resets the current user's saved filters for a domain by deleting the saved row
 * (explicit user action; nothing else clears it). `tab` limits the reset to
 * that category tab (spec 0452).
 */
export async function resetTableFilters(domain: string, tab?: TableConfigTab): Promise<void> {
  await apiClient.delete(`/tables/${domain}/filters`, ...resetRequestArgs(tab))
}

/**
 * Deletes a batch of rows for a domain in one request (currently-selected ids
 * only; the caller decides which ids are selected, never a server-side
 * "select all"). The backend re-checks authorization per row and reports any
 * id it could not delete instead of failing the whole request.
 */
export async function bulkDeleteTableRows(
  domain: string,
  ids: number[],
): Promise<BulkDeleteResult> {
  const { data } = await apiClient.post<ApiResponse<BulkDeleteResult>>(
    `/tables/${domain}/bulk-delete`,
    { ids },
  )
  return data.data
}

/**
 * Fetches the distinct values of one column for its Set Filter, restricted by
 * the filters currently active on the OTHER columns (Excel-like behavior; see
 * 0004). Called directly from the Set Filter's async `values` callback, not
 * through TanStack Query — AG Grid owns that callback's lifecycle.
 */
export async function fetchTableColumnValues(
  domain: string,
  payload: TableColumnValuesPayload,
): Promise<TableColumnValuesResponse> {
  const { data } = await apiClient.post<ApiResponse<TableColumnValuesResponse>>(
    `/tables/${domain}/values`,
    payload,
  )
  return data.data
}
