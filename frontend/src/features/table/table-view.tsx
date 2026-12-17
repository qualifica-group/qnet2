import { forwardRef, useEffect, type ReactNode } from 'react'
import { useTranslation } from 'react-i18next'
import { cn } from '@/lib/utils'
import { apiErrorMessage } from '@/lib/forbidden-message'
import { Button } from '@/components/ui/button'
import { Skeleton } from '@/components/ui/skeleton'
import { DataTable } from '@/components/data-table/data-table'
import { useTableConfig } from '@/features/table/use-table-config'
import { TableToolbar } from '@/features/table/table-toolbar'
import { TableFilterBar } from '@/features/table/table-filter-bar'
import {
  INLINE_ACTION_LIMIT,
  LABELED_ACTIONS_COLUMN_WIDTH,
  inlineActionsColumnWidth,
  splitInlineActions,
} from '@/features/table/row-actions'
import { RowGroupingBar } from '@/features/table/row-grouping-bar'
import { useRowGroupColumns } from '@/features/table/use-row-group-columns'
import { ActiveFilterChips } from '@/features/table/custom-filters/active-filter-chips'
import { useTableExport } from '@/features/exports/use-table-export'
import { buildTableViewSlots } from '@/features/table/table-view-slots'
import { useTableViewController, type TableViewHandle } from '@/features/table/use-table-view-controller'
import { gridMountKey } from '@/features/table/grid-mount-key'
import type { TableViewProps } from '@/features/table/table-view-props'
import type { TableActionDefinition } from '@/features/table/types'

export type { TableViewHandle } from '@/features/table/use-table-view-controller'

const GROUP_KEY_SEPARATOR = ','

/**
 * Explicit actions-column width for the opt-in action layouts and for pinned
 * actions (one slot per inline icon, plus the overflow button); undefined =
 * DataTable default.
 */
function actionsColumnWidthFor(
  actions: TableActionDefinition[],
  labeledActions: boolean | undefined,
  inlineAllActions: boolean | undefined,
): number | undefined {
  if (labeledActions) {
    return LABELED_ACTIONS_COLUMN_WIDTH
  }
  if (inlineAllActions) {
    return actions.length > INLINE_ACTION_LIMIT ? inlineActionsColumnWidth(actions.length) : undefined
  }
  const { visible, overflow } = splitInlineActions(actions)
  const slots = visible.length + (overflow.length > 0 ? 1 : 0)
  return actions.some((action) => action.pinned) && slots > INLINE_ACTION_LIMIT + 1 ? inlineActionsColumnWidth(slots) : undefined
}

/**
 * Generic, domain-driven table. Given a `domain`, it loads the backend config,
 * builds the SSRM datasource, and mounts the agnostic DataTable wrapper fused
 * under a unified toolbar (spec 0009: row count on the left; reset filters,
 * options and fullscreen on the right). The quick-search, the
 * advanced filters and the saved filters sit in their own block ABOVE the grid
 * (`TableFilterBar`).
 * It owns loading/error/empty states, the SSRM
 * refresh mechanism, and the toolbar's client state (search term, floating
 * filters, fullscreen), but holds NO domain logic: custom rendering and action
 * behavior arrive entirely via props (`renderers`, `onAction`, `isBusy`,
 * `decorateRow`). The state wiring itself lives in `useTableViewController`
 * (engineering.md §6) — this component stays a thin render orchestrator.
 *
 * Adding a new domain requires no change here — only a new adapter that mounts
 * this component with its `domain`, renderer map and action handler.
 */
export const TableView = forwardRef<TableViewHandle, TableViewProps>(
  function TableView(
    {
      domain,
      scope,
      rowScope,
      defaultFilterModel,
      forcedFilterModel,
      onFilterModelChange,
      onRowCountChanged,
      renderers,
      onAction,
      isBusy,
      decorateRow,
      iconMap,
      labeledActions,
      inlineAllActions,
      resolveActionState,
      resolveActionHref,
      importSlot,
      isRowSelectable,
      getBulkActions,
      onRowGroupColumnsChange,
      disableBuiltinDelete,
      enableRowSelection,
      masterDetail,
      detailCellRenderer,
      detailRowAutoHeight,
      advancedFiltersOverride,
      onAdvancedFiltersOverrideCleared,
      hiddenAdvancedFilters,
      pageAdvancedFilter,
      advancedFiltersRedirect,
      pinnedFilters,
      renderFooter,
      onAggregatesChange,
      pinnedRowSlot,
      interceptCellCommit,
      treeData,
      exportMenu,
    },
    ref,
  ) {
    const { t, i18n } = useTranslation()
    // Read once as a primitive: every downstream memo in the controller keys
    // on this value, not on the `scope`/`rowScope` object identity (a caller
    // may pass a fresh object literal every render).
    const productCategoryId = scope?.productCategoryId
    const productCategoryBranchId = scope?.productCategoryBranchId
    const opportunityId = rowScope?.opportunityId
    const quoteId = rowScope?.quoteId
    const registryId = rowScope?.registryId
    const referentId = rowScope?.referentId
    const workOrderType = rowScope?.workOrderType
    const { data: config, error: configError, isPending, isError, refetch } = useTableConfig(domain, scope)

    const view = useTableViewController(
      {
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
        onAction,
        isBusy,
        decorateRow,
        iconMap,
        labeledActions,
        inlineAllActions,
        resolveActionState,
        resolveActionHref,
        getBulkActions,
        disableBuiltinDelete,
        enableRowSelection,
        advancedFiltersOverride,
        onAdvancedFiltersOverrideCleared,
        hiddenAdvancedFilters,
        pageAdvancedFilter,
        advancedFiltersRedirect,
        pinnedFilters,
        treeData,
        config,
        refetchConfig: refetch,
        t,
      },
      ref,
    )

    const tableExport = useTableExport(domain)

    const { filterModel } = view
    useEffect(() => {
      onFilterModelChange?.(filterModel)
    }, [filterModel, onFilterModelChange])

    useEffect(() => {
      onAggregatesChange?.(view.aggregates)
    }, [onAggregatesChange, view.aggregates])

    // Keyed on the joined ids: the hook hands out a fresh array on every render while grouped.
    const { groupedIds } = useRowGroupColumns(view.gridApi, config?.row_grouping?.max_depth ?? 0)
    const groupedKey = groupedIds.join(GROUP_KEY_SEPARATOR)
    useEffect(() => {
      onRowGroupColumnsChange?.(groupedKey === '' ? [] : groupedKey.split(GROUP_KEY_SEPARATOR))
    }, [groupedKey, onRowGroupColumnsChange])

    let content: ReactNode
    if (isPending) {
      content = (
        <div className="flex h-full flex-col gap-2 p-3">
          {Array.from({ length: 8 }).map((_, index) => (
            <Skeleton key={index} className="h-8 w-full" />
          ))}
        </div>
      )
    } else if (isError) {
      content = (
        <div className="flex h-full flex-col items-start gap-3 p-4">
          <p className="text-sm text-destructive">{apiErrorMessage(configError, t('table.loadError'), i18n)}</p>
          <Button variant="outline" size="sm" onClick={() => void refetch()}>
            {t('common.retry')}
          </Button>
        </div>
      )
    } else if (config.columns.length === 0) {
      content = (
        <p className="p-4 text-sm text-muted-foreground">
          {t('table.emptyConfig')}
        </p>
      )
    } else {
      content = (
        <DataTable
          key={gridMountKey(view.layoutVersion, config.attributeCategoryIds)}
          domain={domain}
          productCategoryId={productCategoryId}
          productCategoryBranchId={productCategoryBranchId}
          opportunityId={opportunityId}
          quoteId={quoteId}
          registryId={registryId}
          referentId={referentId}
          columns={config.columns}
          datasource={view.datasource}
          positionStore={view.positionStore}
          blockSize={config.defaultPagination.limit}
          cellRenderers={renderers}
          renderRowActions={view.renderRowActions}
          actionsHeaderLabel="table.actionsHeader"
          actionsColumnHasOverflow={!inlineAllActions && splitInlineActions(config.actions).overflow.length > 0}
          actionsColumnWidth={actionsColumnWidthFor(config.actions, labeledActions, inlineAllActions)}
          onGridReady={view.handleGridReady}
          onColumnStateChanged={view.handleColumnStateChanged}
          initialFilterModel={view.initialFilterModel}
          onFilterChanged={view.handleGridFilterChanged}
          onRowCountChanged={view.handleRowCountChanged}
          enableSelection={view.enableSelection}
          onSelectionChanged={view.handleSelectionChanged}
          isRowSelectable={isRowSelectable}
          masterDetail={masterDetail}
          detailCellRenderer={detailCellRenderer}
          detailRowAutoHeight={detailRowAutoHeight}
          interceptCellCommit={interceptCellCommit}
          treeData={treeData}
          rowGrouping={config.row_grouping}
        />
      )
    }

    const footer = renderFooter ? renderFooter(view.aggregates) : null

    const { savedViewsSlot, exportSlot, dialogs } = buildTableViewSlots({
      domain,
      t,
      gridApi: view.gridApi,
      config,
      advancedFilters: view.advancedFilters,
      setFiltersCustomizedLocally: view.setFiltersCustomizedLocally,
      customFilters: view.customFilters,
      canPublishFilterViews: view.canPublishFilterViews,
      canExport: view.canExport,
      exportState: tableExport.exportState,
      exportOpen: tableExport.open,
      onExportOpen: () => tableExport.setOpen(true),
      onExportOpenChange: tableExport.setOpen,
      onStartExport: tableExport.startExport,
      getSearchTerm: view.toolbar.getSearchTerm,
      opportunityId,
      quoteId,
      registryId,
      referentId,
      workOrderType,
      productCategoryId,
      productCategoryBranchId,
      selection: view.selection,
      exportMenu,
    })

    return (
      <>
        <div
          className={cn(
            'flex min-h-0 flex-col gap-2',
            view.toolbar.fullscreen &&
              'fixed inset-0 z-50 bg-background/80 p-3 backdrop-blur-sm sm:p-4',
          )}
        >
          <TableFilterBar
            searchEnabled={view.searchEnabled}
            searchPlaceholder={view.searchPlaceholder}
            searchInputRef={view.toolbar.searchInputRef}
            searchValue={view.toolbar.searchInput}
            onSearchChange={view.toolbar.setSearchInput}
            searchShortcut={view.toolbar.searchShortcut}
            advancedFilterDescriptors={view.advancedFilterDescriptors}
            advancedFilters={view.advancedFilters}
            advancedFiltersOpen={view.toolbar.advancedFiltersOpen}
            onToggleAdvancedFilters={view.toolbar.toggleAdvancedFilters}
            advancedFiltersPinned={pinnedFilters}
            savedViewsSlot={savedViewsSlot}
          />

          <div className="flex min-h-0 flex-1 flex-col overflow-hidden rounded-xl border border-border bg-card shadow-sm">
            <TableToolbar
              rowCount={view.toolbar.rowCount}
              bulkActionsSlot={view.bulkActionsSlot}
              filtersActive={view.isFilterCustomized}
              onResetFilters={() => void view.handleResetFilters()}
              resettingFilters={view.resettingFilters}
              layoutCustomized={view.isCustomized}
              onResetLayout={() => void view.handleResetLayout()}
              resettingLayout={view.resettingLayout}
              fullscreen={view.toolbar.fullscreen}
              onToggleFullscreen={view.toolbar.toggleFullscreen}
              importSlot={importSlot}
              exportSlot={exportSlot}
              filterChipsSlot={
                pinnedFilters ? (
                  <ActiveFilterChips chips={view.filterChips.chips} onClearAll={view.filterChips.onClearAll} inline />
                ) : undefined
              }
              filtersToggle={
                pinnedFilters && view.advancedFilterDescriptors.length > 0
                  ? {
                      open: view.toolbar.advancedFiltersOpen,
                      activeCount: view.advancedFilters.activeCount,
                      onToggle: view.toolbar.toggleAdvancedFilters,
                    }
                  : undefined
              }
            />

            {pinnedFilters ? null : (
              <ActiveFilterChips chips={view.filterChips.chips} onClearAll={view.filterChips.onClearAll} />
            )}

            {config?.row_grouping?.enabled ? (
              <RowGroupingBar gridApi={view.gridApi} columns={config.columns} rowGrouping={config.row_grouping} />
            ) : null}

            <div
              ref={view.gridContainerRef}
              className={cn('min-h-0 w-full', view.toolbar.fullscreen && 'flex-1')}
              style={view.gridHeight === null ? undefined : { height: view.gridHeight }}
            >
              {content}
            </div>

            {pinnedRowSlot}
            {footer ? <div className="border-t border-border px-3 py-1.5">{footer}</div> : null}
          </div>
        </div>

        {dialogs}
      </>
    )
  },
)
