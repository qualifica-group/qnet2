import { useCallback, useEffect, useImperativeHandle, useMemo, useRef, useState, type Ref } from 'react'
import type { GridApi, GridReadyEvent } from 'ag-grid-community'
import { registerPresetSetFilterValues } from '@/components/data-table/preset-set-filter-values'
import { toTypedOnlyFilterModels } from '@/components/data-table/typed-only-filter-models'
import { useAbilities } from '@/features/auth/use-abilities'
import { resolveRowGrouping, resolveTreeGroupColumnId } from '@/features/table/row-grouping'
import { createSsrmDatasource, type SsrmDatasource } from '@/features/table/ssrm-datasource'
import { useTableToolbarState, type TableToolbarState } from '@/features/table/use-table-toolbar-state'
import { useTableLocalFilters } from '@/features/table/use-table-local-filters'
import { useTablePositionStore } from '@/features/table/table-position-store'
import { useAdvancedFiltersOpenKey } from '@/features/table/table-advanced-filters-open-storage'
import type { GridPositionStore } from '@/components/data-table/grid-position'
import type { TableConfigScope } from '@/features/table/use-table-config'
import { useTableAdvancedFilters } from '@/features/table/advanced-filters/use-table-advanced-filters'
import type { UseAdvancedFiltersResult } from '@/features/table/advanced-filters/use-advanced-filters'
import type { AdvancedFilterDescriptor, AdvancedFiltersRedirect, AdvancedFilterValues, PageAdvancedFilter } from '@/features/table/advanced-filters/types'
import { useBulkActionsSlot, type BulkAction, type TableSelection } from '@/features/table/use-bulk-actions-slot'
import { EMPTY_FILTER_MODEL } from '@/features/table/use-table-layout-persistence'
import { useCustomFilterState, type UseCustomFilterStateResult } from '@/features/table/custom-filters/use-custom-filter-state'
import type { TableConfig, TableRowsAggregates, WorkOrderTypeScope } from '@/features/table/types'

/** Imperative handle exposed by the generic table to its domain adapter. */
export interface TableViewHandle {
  /** Purges and reloads the SSRM cache (call after a CRUD mutation). */
  refresh: () => void
  /** Clears the current row selection (call after a bulk action succeeds). */
  clearSelection: () => void
  /**
   * Merges `patch` into the live column filter model; a `null` value removes
   * that column's filter. No-op until the grid is ready.
   */
  setFilterModel: (patch: Record<string, unknown>) => void
}

export interface UseTableViewGridStateArgs {
  domain: string
  scope?: TableConfigScope
  productCategoryId?: number
  productCategoryBranchId?: number
  opportunityId?: number
  quoteId?: number
  /** Applied when the saved filter model is empty (see `TableViewProps.defaultFilterModel`). */
  defaultFilterModel?: Record<string, unknown>
  /** Merged over the saved/default model at mount (see `TableViewProps.forcedFilterModel`). */
  forcedFilterModel?: Record<string, unknown>
  registryId?: number
  /** Row-set scope to one Referente (spec 0336); a no-op for every domain but `commission-configurations`. */
  referentId?: number
  /** Row-set scope to one work order type (spec 0359 D-2); a no-op for every domain but `work-orders`. */
  workOrderType?: WorkOrderTypeScope
  onRowCountChanged?: (count: number | null) => void
  getBulkActions?: (selection: TableSelection) => BulkAction[]
  disableBuiltinDelete?: boolean
  /** See `TableViewProps.enableRowSelection`. */
  enableRowSelection?: boolean
  advancedFiltersOverride?: AdvancedFilterValues | null
  onAdvancedFiltersOverrideCleared?: () => void
  hiddenAdvancedFilters?: readonly string[]
  pageAdvancedFilter?: PageAdvancedFilter
  advancedFiltersRedirect?: AdvancedFiltersRedirect
  /** See `TableViewProps.pinnedFilters`: no quick-search at all. */
  pinnedFilters?: boolean
  treeData?: boolean
  /** The loaded config (or `undefined` while pending/erroring). */
  config: TableConfig | undefined
}

export interface UseTableViewGridStateResult {
  canExport: boolean
  exportOpen: boolean
  setExportOpen: (open: boolean) => void
  canPublishFilterViews: boolean
  initialFilterModel: Record<string, unknown>
  gridApi: GridApi | null
  handleGridReady: (event: GridReadyEvent) => void
  /** Purges and reloads the SSRM cache (back to page 1); shared with layout/filter persistence. */
  refreshGrid: () => void
  /** The domain's global quick-search allow-list (spec 0009), needed by the filters-state hook to build the placeholder. */
  searchable: string[]
  searchEnabled: boolean
  toolbar: TableToolbarState
  bulkActionsSlot: ReturnType<typeof useBulkActionsSlot>['bulkActionsSlot']
  enableSelection: boolean
  selection: TableSelection
  handleSelectionChanged: (selection: TableSelection) => void
  handleRowCountChanged: (count: number) => void
  /** The domain's active custom filter (spec 0158), needed by the filters-state hook too. */
  customFilterState: UseCustomFilterStateResult
  advancedFilterDescriptors: AdvancedFilterDescriptor[]
  advancedFilters: UseAdvancedFiltersResult
  aggregates: TableRowsAggregates | undefined
  datasource: SsrmDatasource
  /** Sort, page and page size kept across the grid's remounts; `undefined` without a signed-in user. */
  positionStore: GridPositionStore | undefined
}

/**
 * Owns the grid API, the SSRM datasource and every piece of state that feeds
 * it directly: export/publish gates, bulk selection, the unified toolbar and
 * the advanced-filter catalog. Paired with `use-table-view-filters-state.ts`
 * (which depends on this hook's output) by `use-table-view-controller.ts` —
 * split purely to keep each file under the engineering.md §6 size budget.
 */
export function useTableViewGridState(
  args: UseTableViewGridStateArgs,
  ref: Ref<TableViewHandle>,
): UseTableViewGridStateResult {
  const {
    domain,
    scope,
    productCategoryId,
    productCategoryBranchId,
    opportunityId,
    quoteId,
    defaultFilterModel,
    forcedFilterModel,
    registryId,
    referentId,
    workOrderType,
    onRowCountChanged,
    getBulkActions,
    disableBuiltinDelete,
    enableRowSelection,
    advancedFiltersOverride,
    onAdvancedFiltersOverrideCleared,
    hiddenAdvancedFilters,
    pageAdvancedFilter,
    advancedFiltersRedirect,
    pinnedFilters = false,
    treeData,
    config,
  } = args

  // Export is generic (spec 0014): TableView owns the grid api, so it gates,
  // builds and mounts the export affordance itself — no per-module wiring.
  const { can } = useAbilities()
  const canExport = can(`${domain}.export`)
  const [exportOpen, setExportOpen] = useState(false)
  // Spec 0158 D-3: `shared` visibility on a filter view of ANY domain
  // requires this one, domain-agnostic permission.
  const canPublishFilterViews = can('table-filter-views.publish')

  // The saved filterModel replayed into the grid on mount. Stable identity per
  // config load so it can seed the persisted-baseline ref below.
  const initialFilterModel = useMemo(() => {
    const saved = toTypedOnlyFilterModels(config?.filterState ?? EMPTY_FILTER_MODEL, config?.columns ?? [])
    const base = Object.keys(saved).length === 0 && defaultFilterModel ? defaultFilterModel : saved
    if (!forcedFilterModel) {
      return base
    }
    // A `null` forced key clears the saved filter on that column instead of being replayed as a filter.
    return Object.fromEntries(Object.entries({ ...base, ...forcedFilterModel }).filter(([, value]) => value !== null))
  }, [config?.filterState, config?.columns, defaultFilterModel, forcedFilterModel])

  // SSRM rows are not cached by TanStack Query, so they cannot be invalidated
  // through the queryClient. We hold the grid API and purge its server-side
  // cache directly. Stored in state (not a ref) so the imperative handle picks
  // up the API once the grid is ready.
  const [gridApi, setGridApi] = useState<GridApi | null>(null)
  const handleGridReady = useCallback((event: GridReadyEvent) => {
    setGridApi(event.api)
  }, [])

  // Purges and reloads the SSRM cache after a filter/search change: the row set
  // is a new one, so the grid restarts from page 1.
  // The datasource is built further down (it depends on hooks that themselves
  // call `refreshGrid`), so it is reached through a ref to avoid a cycle.
  const datasourceRef = useRef<SsrmDatasource | null>(null)
  const refreshGrid = useCallback(() => {
    // Spec 0178 D-2: forget the block-0 total so a page > 1 recounts after a write.
    datasourceRef.current?.resetKnownTotal()
    gridApi?.refreshServerSide({ purge: true })
  }, [gridApi])

  // Reloads the rows in place after a write (the imperative handle every domain
  // adapter calls after a save, a delete, a closed notes dialog; the bulk delete
  // below): same rows, same page and sort. A purge would drop the row count to
  // one page until the response, and AG Grid would clamp the user back to page 1.
  const refreshRows = useCallback(() => {
    datasourceRef.current?.resetKnownTotal()
    gridApi?.refreshServerSide({ purge: false })
  }, [gridApi])

  // Bulk selection (current page only, per the SSRM select-all contract),
  // the generic bulk-delete flow and any domain-supplied extra bulk action
  // (spec 0048 AC-041) — see `use-bulk-actions-slot.ts`.
  const {
    onSelectionChanged: handleSelectionChanged,
    clearSelection,
    enableSelection,
    selection,
    bulkActionsSlot,
  } = useBulkActionsSlot({
    domain,
    gridApi,
    actions: config?.actions,
    refresh: refreshRows,
    getBulkActions,
    disableBuiltinDelete,
    enableRowSelection,
  })

  // The domain's global quick-search allow-list (spec 0009); empty ⇒ no search
  // box. Drives both the search affordance and the placeholder labels.
  const searchable = useMemo(
    () => config?.searchable ?? [],
    [config?.searchable],
  )
  // Pinned filters carry the page's own text search: a term restored from an
  // earlier visit would narrow the rows with no field to clear it.
  const searchEnabled = searchable.length > 0 && !pinnedFilters

  // The quick search and active custom filter kept in the browser across a
  // reload; column/advanced filters are restored from the config instead.
  const localFilters = useTableLocalFilters({ domain, productCategoryId, productCategoryBranchId, opportunityId, quoteId, registryId, referentId })
  // Sort, page and page size, kept while the list is left for a record.
  const positionStore = useTablePositionStore({ domain, productCategoryId, productCategoryBranchId, opportunityId, quoteId, registryId, referentId, workOrderType })

  // Client-only toolbar state (search term + ⌘K, floating filters, fullscreen,
  // live row count), owned by a dedicated hook so this component stays a thin
  // orchestrator (engineering.md §6).
  const advancedFiltersOpenKey = useAdvancedFiltersOpenKey(domain)
  const toolbar = useTableToolbarState({
    gridApi,
    searchEnabled,
    initialSearch: pinnedFilters ? '' : localFilters.initial.search,
    searchMinLength: config?.searchMinLength,
    advancedFiltersOpenKey,
  })

  // Feeds the toolbar's own "N rows" counter AND, additively, the caller's
  // `onRowCountChanged` (spec 0067 D-9) — composed here so `DataTable` keeps
  // wiring a single handler regardless of whether a caller supplies one.
  // Bound to a local identifier first: the setState setter is referentially
  // stable, but calling it as `toolbar.setRowCount(count)` (a member
  // expression callee) makes exhaustive-deps ask for the whole `toolbar`
  // object instead — a plain identifier call avoids that ambiguity.
  const { setRowCount } = toolbar
  const handleRowCountChanged = useCallback(
    (count: number) => {
      setRowCount(count)
      onRowCountChanged?.(count)
    },
    [setRowCount, onRowCountChanged],
  )

  // The domain's active custom filter (spec 0158), restored from the browser. Built
  // BEFORE `useTableAdvancedFilters` so its `notifyExternalChange` can be
  // wired into the panel's `onApplied` below without a callback cycle
  // between the two hooks (see `use-table-custom-filters.ts`).
  const customFilterState = useCustomFilterState(localFilters.initial.customFilter)

  // Mirror both into browser storage on every change (clearing removes the entry).
  const { persist: persistLocalFilters } = localFilters
  const { searchInput } = toolbar
  const activeCustomFilter = customFilterState.state
  useEffect(() => {
    persistLocalFilters({ search: searchInput, customFilter: activeCustomFilter })
  }, [persistLocalFilters, searchInput, activeCustomFilter])

  // The domain's advanced filter catalog (spec 0032); empty ⇒ the toolbar
  // hides the toggle entirely and the panel never mounts. Draft/applied
  // state, dependencies and persistence are owned by the dedicated hook;
  // Apply/Reset purge-reload the grid exactly once via `refreshGrid` — and,
  // since a normal Apply/Reset "wins" over an active custom filter (spec
  // 0158 D-2), deactivate it first.
  const { descriptors: advancedFilterDescriptors, filters: advancedFilters } =
    useTableAdvancedFilters({
      domain,
      scope,
      descriptors: config?.advancedFilters,
      applied: config?.appliedAdvancedFilters,
      onApplied: () => {
        customFilterState.notifyExternalChange()
        refreshGrid()
      },
      override: advancedFiltersOverride,
      onOverrideCleared: onAdvancedFiltersOverrideCleared,
      liveApply: pinnedFilters,
      hidden: hiddenAdvancedFilters,
      pageFilter: pageAdvancedFilter,
      redirect: advancedFiltersRedirect,
    })

  // The domain's own aggregate figures over the WHOLE filtered set (spec
  // 0156 D-3), refreshed on every SSRM response; `undefined` for a domain
  // with no `aggregates()` override. Only read when the caller supplies
  // `renderFooter`, but always tracked — an unused `useState` here costs
  // nothing and keeps the datasource memo below a single shape either way.
  const [aggregates, setAggregates] = useState<TableRowsAggregates | undefined>(undefined)

  // One datasource instance per domain; stable across re-renders. The current
  // search term and applied advanced filters are read lazily via getters, so
  // typing/toggling never rebuilds it (the grid is purge-reloaded instead).
  const rowGrouping = useMemo(
    () => resolveRowGrouping(config?.row_grouping, config?.columns ?? []),
    [config?.row_grouping, config?.columns],
  )
  const treeGroupColumnId = resolveTreeGroupColumnId(treeData, config?.columns ?? [])
  const datasource = useMemo(
    () =>
      createSsrmDatasource(domain, {
        getSearch: toolbar.getSearchTerm,
        getAdvancedFilters: advancedFilters.getApplied,
        getCustomFilterRules: customFilterState.getActive,
        productCategoryId,
        productCategoryBranchId,
        opportunityId,
        quoteId,
        registryId,
        referentId,
        workOrderType,
        onAggregates: setAggregates,
        treeData,
        treeGroupColumnId,
        rowGrouping,
      }),
    [
      domain,
      toolbar.getSearchTerm,
      advancedFilters.getApplied,
      customFilterState.getActive,
      productCategoryId,
      productCategoryBranchId,
      opportunityId,
      quoteId,
      registryId,
      referentId,
      workOrderType,
      treeData,
      treeGroupColumnId,
      rowGrouping,
    ],
  )
  useEffect(() => {
    datasourceRef.current = datasource
  }, [datasource])

  const setFilterModel = useCallback(
    (patch: Record<string, unknown>) => {
      if (!gridApi) {
        return
      }
      registerPresetSetFilterValues(gridApi, patch)
      const next = { ...gridApi.getFilterModel(), ...patch }
      for (const key of Object.keys(next)) {
        if (next[key] === null) {
          delete next[key]
        }
      }
      gridApi.setFilterModel(next)
    },
    [gridApi],
  )

  useImperativeHandle(ref, () => ({ refresh: refreshRows, clearSelection, setFilterModel }), [
    refreshRows,
    clearSelection,
    setFilterModel,
  ])

  return {
    canExport,
    exportOpen,
    setExportOpen,
    canPublishFilterViews,
    initialFilterModel,
    gridApi,
    handleGridReady,
    refreshGrid,
    searchable,
    searchEnabled,
    toolbar,
    bulkActionsSlot,
    enableSelection,
    selection,
    handleSelectionChanged,
    handleRowCountChanged,
    customFilterState,
    advancedFilterDescriptors,
    advancedFilters,
    aggregates,
    datasource,
    positionStore,
  }
}
