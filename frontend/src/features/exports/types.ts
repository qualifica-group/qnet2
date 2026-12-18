import type { AdvancedFilterValues } from '@/features/table/advanced-filters/types'
import type { FilterRules, WorkOrderTypeScope } from '@/features/table/types'

/**
 * Generic per-table export types (spec 0014). The feature is parametrized on
 * a `domain` string (e.g. `companies`); every shape below matches the frozen
 * backend contract 1:1 (`ExportRunResource`) so no field is invented here.
 */

/** Lifecycle of an export run, mirrored from `App\Enums\ExportStatus`. */
export type ExportStatus = 'processing' | 'completed' | 'failed' | 'expired'

/** Output file format, mirrored from `App\Enums\ExportFormat`. */
export type ExportFormat = 'csv' | 'xlsx'

/** Format of a generated file: a run may also be a zip (attachments bundle). */
export type ExportRunFormat = ExportFormat | 'zip'

/** How a run was produced: inside the request (`sync`) or by the queued job (`async`). */
export type ExportMode = 'sync' | 'async'

/** One exported column: `colId` selects the value, `header` labels the file. */
export interface ExportColumnInput {
  colId: string
  header: string
}

/** A single sort directive, mirroring the grid's column state sort. */
export interface ExportSortModelItem {
  colId: string
  sort: 'asc' | 'desc'
}

/**
 * Body sent to `POST /exports/{domain}` (frozen contract). `columns` must be
 * non-empty, in the grid's visible order; `sortModel`/`filterModel`/`search`
 * are optional and mirror the current grid state exactly.
 */
export interface CreateExportPayload {
  format: ExportFormat
  /** Name shown in "I miei export" (max 120 chars); omitted ⇒ the backend uses the file name. */
  label?: string
  columns: ExportColumnInput[]
  sortModel?: ExportSortModelItem[]
  filterModel?: Record<string, unknown>
  search?: string
  /** Applied advanced filters (spec 0032), frozen and reapplied by the job. */
  advancedFilters?: AdvancedFilterValues
  /**
   * Custom filter rules (spec 0158), sent in place of `filterModel`/
   * `advancedFilters` when a custom filter is the active one — the backend
   * ignores both (including advanced-filter defaults) whenever this key is
   * present and non-null. Omitted/null ⇒ today's behavior, unchanged.
   */
  customFilterRules?: FilterRules | null
  /**
   * Row-set scope to one parent record (spec 0067 D-5, e.g. an Opportunity's
   * Quotes panel export). Frozen into `ExportRun.state` and reapplied by the
   * generation job. Omitted ⇒ today's unscoped export, unchanged.
   */
  opportunityId?: number | null
  /**
   * Row-set scope to one Contract's Offerta (spec 0095 D-8, the Contract
   * detail's Commesse tab export), same rule as `opportunityId`. Omitted ⇒
   * today's unscoped export, unchanged.
   */
  quoteId?: number | null
  /** Row-set scope to one Anagrafica (spec 0199); a no-op for every domain but `opportunities`, `quotes`, `work-orders`, `tasks`. */
  registryId?: number | null
  /** Row-set scope to one Referente (spec 0336); a no-op for every domain but `commission-configurations`. */
  referentId?: number | null
  /** Row-set scope to one work order type (spec 0359 D-2); snake_case like the rows payload; a no-op for every domain but `work-orders`. */
  work_order_type?: WorkOrderTypeScope | null
  /** Row-set scope to one single-category tab: its rows and its `attr.*` columns. */
  productCategoryId?: number | null
  /** Row-set scope to one parent category's branch (spec 0439: a parent category menu page). */
  productCategoryBranchId?: number | null
}

/** The export run resource returned by every start and run endpoint (spec 0465 data contract). */
export interface ExportRun {
  id: number
  resource: string
  label: string
  status: ExportStatus
  mode: ExportMode
  format: ExportRunFormat
  original_filename: string
  row_count: number | null
  /** Derived: the file is still on disk (`completed`, not expired). */
  has_file: boolean
  error_message: string | null
  created_at: string
  completed_at: string | null
  downloaded_at: string | null
  expires_at: string | null
}

/** Every start endpoint answers `{ export_run }` (envelope `data`). */
export interface ExportRunDetail {
  export_run: ExportRun
}

/** Counters behind the sidebar entry: runs still being generated, and ready ones not yet downloaded. */
export interface ExportRunsSummary {
  processing: number
  ready: number
}

/**
 * Grid state captured for both the export payload and the dialog's summary
 * (N active filters, sort, search, M columns), built once from the live grid
 * API by `buildExportGridState`.
 */
export interface ExportGridState {
  columns: ExportColumnInput[]
  sortModel: ExportSortModelItem[]
  filterModel: Record<string, unknown>
  search: string
}
