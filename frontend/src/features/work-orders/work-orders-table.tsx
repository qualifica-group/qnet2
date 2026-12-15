import { useCallback, useRef, type ReactNode } from 'react'
import { PageHeader } from '@/components/page-header'
import { TableView, type TableViewHandle } from '@/features/table/table-view'
import { ATTRIBUTE_COLUMNS_FROM_FILTERS_SCOPE, type TableConfigScope } from '@/features/table/use-table-config'
import type { TableRowScope } from '@/features/table/types'
import type { AdvancedFiltersRedirect, PageAdvancedFilter } from '@/features/table/advanced-filters/types'
import { WORK_ORDERS_DOMAIN } from '@/features/work-orders/api'
import { useWorkOrderRowActions } from '@/features/work-orders/use-work-order-row-actions'
import { useWorkPhaseTabs } from '@/features/work-orders/use-work-phase-tabs'
import { WorkPhaseTabs } from '@/features/work-orders/work-phase-tabs'
import { useParentCategoryPage } from '@/features/table/parent-category-page/use-parent-category-page'
import { ListTreeTabs } from '@/features/tree/list-tree-tabs'
import { TreeView } from '@/features/tree/tree-view'
import { useListTreeView } from '@/features/tree/use-list-tree-view'
import { WORK_ORDER_TREE_MODULE } from '@/features/work-orders/work-order-tree-config'
import { useIntegrationWorkOrderExportMenu } from '@/integrations/use-integration-work-order-export-menu'
import type { TreeModule } from '@/features/tree/tree-config'

/**
 * "Commesse" lists the `processing` work orders only: the project ones are in "Commesse di
 * Progetto", a module of its own (user decision 2026-11-25, back to spec 0359 D-2).
 */
const PROCESSING_ROW_SCOPE: TableRowScope = { workOrderType: 'processing' }

interface WorkOrdersGridProps {
  /** Grid domain: `work-orders` or the project-only `project-work-orders` (same columns and actions). */
  domain: string
  rowScope?: TableRowScope
  /** Config scope of the grid: the filter-driven flexible-field columns (spec 0374), or a parent category branch. */
  scope?: TableConfigScope
  /** Page action beside the working-phase tabs: the "Commesse di Progetto" create button (spec 0431). */
  createAction?: ReactNode
  /** The "Categoria madre" filter of a parent category menu page, showing the page's category (spec 0439). */
  pageAdvancedFilter?: PageAdvancedFilter
  /** The "Lista" / "Albero" tabs after the breadcrumb (spec 0445). */
  viewTabs: ReactNode
  /** On "Tutte": applying one parent category with a menu page opens that page (user request 2026-12-04). */
  advancedFiltersRedirect?: AdvancedFiltersRedirect
}

/**
 * The grid of the work orders pages (spec 0359): the legacy row actions (the eye, Responsabili e
 * Partecipanti, the tab menu, via `useWorkOrderRowActions`, spec 0405) and their dialogs, the
 * working-phase tabs and the legacy filters always in view, no quick-search (user request 2026-11-27).
 * Permission gating is an affordance only; the backend re-authorizes each call.
 */
function WorkOrdersGrid({
  domain,
  rowScope,
  scope,
  createAction,
  pageAdvancedFilter,
  viewTabs,
  advancedFiltersRedirect,
}: WorkOrdersGridProps) {
  const tableRef = useRef<TableViewHandle>(null)
  const refreshGrid = useCallback(() => {
    tableRef.current?.refresh()
  }, [])
  const workPhaseTabs = useWorkPhaseTabs(tableRef)
  // Every row opens in the module of its type, whichever grid lists it (2026-11-25).
  const { handleAction, resolveActionHref, iconMap, renderers, sheet, dialogs } = useWorkOrderRowActions({
    onMutated: refreshGrid,
  })
  // The integrations' reports of the Commesse grid, e.g. Formalab's courses summary (spec 0456).
  const exportMenu = useIntegrationWorkOrderExportMenu(
    { productCategoryBranchId: scope?.productCategoryBranchId ?? null, workOrderType: rowScope?.workOrderType ?? null },
    domain === WORK_ORDERS_DOMAIN,
  )

  return (
    <div className="flex flex-1 flex-col gap-4">
      <PageHeader
        leading={viewTabs}
        actions={
          <div className="flex min-w-0 flex-wrap items-center justify-end gap-2">
            <WorkPhaseTabs active={workPhaseTabs.active} counts={workPhaseTabs.counts} onSelect={workPhaseTabs.select} />
            {createAction}
          </div>
        }
      />

      <TableView
        ref={tableRef}
        domain={domain}
        scope={scope}
        rowScope={rowScope}
        pinnedFilters
        pageAdvancedFilter={pageAdvancedFilter}
        advancedFiltersRedirect={advancedFiltersRedirect}
        onFilterModelChange={workPhaseTabs.onFilterModelChange}
        onAggregatesChange={workPhaseTabs.onAggregatesChange}
        renderers={renderers}
        onAction={handleAction}
        resolveActionHref={resolveActionHref}
        iconMap={iconMap}
        exportMenu={exportMenu}
        enableRowSelection={exportMenu !== undefined}
      />

      {sheet}
      {dialogs}
    </div>
  )
}

interface WorkOrdersPageProps {
  /** The page's route, whose parent category menu entries add `?parent_category=<id>` (spec 0439). */
  listRoute: string
  /** The page's menu label, the first half of a parent category page title. */
  labelKey: string
  domain: string
  rowScope?: TableRowScope
  treeModule: TreeModule
  /**
   * "Commesse" offers no create: its commessa is born inside an offer's perimeter (spec 0093 D-13).
   * "Commesse di Progetto" creates one without an offer (spec 0431).
   */
  createAction?: ReactNode
}

/**
 * A work orders page: the grid, or one parent category's commesse when opened from its menu entry
 * (spec 0439); the "Albero" tab groups the same commesse (spec 0445). "Commesse" and "Commesse di
 * Progetto" are the same page (user request 2026-12-09), each on its own domain and tree.
 */
export function WorkOrdersPage({ listRoute, labelKey, domain, rowScope, treeModule, createAction }: WorkOrdersPageProps) {
  const page = useParentCategoryPage(listRoute, labelKey, domain, ATTRIBUTE_COLUMNS_FROM_FILTERS_SCOPE)
  const { view, setView } = useListTreeView()
  const viewTabs = <ListTreeTabs view={view} onViewChange={setView} />

  if (view === 'tree') {
    return (
      <div className="flex flex-1 flex-col gap-4">
        <PageHeader leading={viewTabs} actions={createAction} />
        <TreeView key={page.tableKey} module={treeModule} parentCategoryId={page.scope?.productCategoryBranchId ?? null} />
      </div>
    )
  }

  return (
    <WorkOrdersGrid
      viewTabs={viewTabs}
      key={page.tableKey}
      domain={domain}
      rowScope={rowScope}
      scope={page.scope}
      pageAdvancedFilter={page.pageAdvancedFilter}
      advancedFiltersRedirect={page.advancedFiltersRedirect}
      createAction={createAction}
    />
  )
}

/** "Commesse" adapter: the `work-orders` grid narrowed to `processing` work orders. */
export function WorkOrdersTable() {
  return (
    <WorkOrdersPage
      listRoute="/work-orders"
      labelKey="navigation.workOrders"
      domain={WORK_ORDERS_DOMAIN}
      rowScope={PROCESSING_ROW_SCOPE}
      treeModule={WORK_ORDER_TREE_MODULE}
    />
  )
}
