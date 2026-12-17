import type { ReactNode } from 'react'
import type { TFunction } from 'i18next'
import type { GridApi } from 'ag-grid-community'
import { Download } from 'lucide-react'
import { DropdownMenuItem } from '@/components/ui/dropdown-menu'
import { ExportDialog } from '@/features/exports/export-dialog'
import type { ExportState, ExternalExport } from '@/features/exports/use-export'
import { SavedViewsSlot } from '@/features/table/saved-views-slot'
import { RuleBuilderDialog } from '@/features/table/custom-filters/rule-builder-dialog'
import type { UseTableCustomFiltersResult } from '@/features/table/custom-filters/use-table-custom-filters'
import type { UseAdvancedFiltersResult } from '@/features/table/advanced-filters/use-advanced-filters'
import type { TableExportMenuContext } from '@/features/table/table-view-props'
import type { TableSelection } from '@/features/table/use-bulk-actions-slot'
import type { TableColumn, TableConfig, TableRow, WorkOrderTypeScope } from '@/features/table/types'

const NO_COLUMNS: TableColumn[] = []

interface TableViewSlotsArgs {
  domain: string
  t: TFunction
  gridApi: GridApi<TableRow> | null
  config: TableConfig | undefined
  advancedFilters: UseAdvancedFiltersResult
  setFiltersCustomizedLocally: (hasFilters: boolean) => void
  customFilters: UseTableCustomFiltersResult
  canPublishFilterViews: boolean
  canExport: boolean
  /** The export flow the sheet renders (`useTableExport`). */
  exportState: ExportState
  exportOpen: boolean
  onExportOpen: () => void
  onExportOpenChange: (open: boolean) => void
  /** Starts a report of the export menu and opens the sheet on its progress. */
  onStartExport: (external: ExternalExport) => void
  getSearchTerm: () => string
  opportunityId?: number
  quoteId?: number
  registryId?: number
  referentId?: number
  workOrderType?: WorkOrderTypeScope
  /** The selected single-category tab, carried into the export. */
  productCategoryId?: number
  /** The parent category of a menu page (spec 0439), carried into the export. */
  productCategoryBranchId?: number
  /** The grid's current selection, handed to the domain's export menu (spec 0460). */
  selection: TableSelection
  exportMenu?: (context: TableExportMenuContext) => ReactNode
}

interface TableViewSlots {
  savedViewsSlot: ReactNode
  exportSlot: ReactNode
  dialogs: ReactNode
}

/**
 * Assembles the saved-views slot (filter bar), the export slot (toolbar) and the two dialogs they
 * open (export, custom filter rule builder — spec 0014/0158), given the state
 * `TableView` already owns. A plain factory function (not a hook: it calls no
 * hooks of its own), extracted purely to keep `table-view.tsx` under the
 * engineering.md §6 size budget.
 */
export function buildTableViewSlots({
  domain,
  t,
  gridApi,
  config,
  advancedFilters,
  setFiltersCustomizedLocally,
  customFilters,
  canPublishFilterViews,
  canExport,
  exportState,
  exportOpen,
  onExportOpen,
  onExportOpenChange,
  onStartExport,
  getSearchTerm,
  opportunityId,
  quoteId,
  registryId,
  referentId,
  workOrderType,
  productCategoryId,
  productCategoryBranchId,
  selection,
  exportMenu,
}: TableViewSlotsArgs): TableViewSlots {
  const savedViewsSlot = (
    <SavedViewsSlot
      domain={domain}
      gridApi={gridApi}
      config={config}
      advancedFilters={advancedFilters}
      onFilterModelApplied={setFiltersCustomizedLocally}
      onApplyRules={customFilters.applyRules}
      onNewCustomFilter={customFilters.openNewFilter}
      onEditCustomFilter={customFilters.openEditFilter}
      activeCustomFilterViewId={customFilters.active.state?.viewId}
      canPublish={canPublishFilterViews}
    />
  )

  const exportEnabled = canExport || exportMenu !== undefined
  const genericExportItem = canExport ? (
    <DropdownMenuItem
      onSelect={(event) => {
        event.preventDefault()
        onExportOpen()
      }}
    >
      <Download aria-hidden="true" />
      {t('exports.action')}
    </DropdownMenuItem>
  ) : null

  const exportSlot = exportMenu
    ? exportMenu({
        gridApi,
        columns: config?.columns ?? NO_COLUMNS,
        search: getSearchTerm(),
        advancedFilters: advancedFilters.requestValues,
        customFilterRules: customFilters.active.state?.rules ?? null,
        selection,
        openGenericExport: onExportOpen,
        startExport: onStartExport,
        genericExportItem,
      })
    : genericExportItem

  const dialogs = (
    <>
      {exportEnabled && config ? (
        <ExportDialog
          exportState={exportState}
          open={exportOpen}
          onOpenChange={onExportOpenChange}
          gridApi={gridApi}
          columns={config.columns}
          search={getSearchTerm()}
          advancedFilters={advancedFilters.requestValues}
          customFilterRules={customFilters.active.state?.rules ?? null}
          opportunityId={opportunityId}
          quoteId={quoteId}
          registryId={registryId}
          referentId={referentId}
          workOrderType={workOrderType}
          productCategoryId={productCategoryId}
          productCategoryBranchId={productCategoryBranchId}
        />
      ) : null}

      {config ? (
        <RuleBuilderDialog
          domain={domain}
          open={customFilters.builderOpen}
          onOpenChange={(next) => {
            if (!next) {
              customFilters.closeBuilder()
            }
          }}
          columns={config.columns}
          editingView={customFilters.editingView}
          canPublish={canPublishFilterViews}
          onApply={customFilters.applyRules}
        />
      ) : null}
    </>
  )

  return { savedViewsSlot, exportSlot, dialogs }
}
