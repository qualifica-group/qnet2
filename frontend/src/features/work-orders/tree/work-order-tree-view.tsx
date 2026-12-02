import { useTranslation } from 'react-i18next'
import { Skeleton } from '@/components/ui/skeleton'
import { WorkOrderTreeActions } from '@/features/work-orders/tree/work-order-tree-actions'
import { WorkOrderTreeGrid } from '@/features/work-orders/tree/work-order-tree-grid'
import { WorkOrderTreeLevels } from '@/features/work-orders/tree/work-order-tree-levels'
import { WorkOrderTreeNodeDialog } from '@/features/work-orders/tree/work-order-tree-node-dialog'
import { useWorkOrderTreeNodeDialog } from '@/features/work-orders/tree/use-work-order-tree-node-dialog'
import { useWorkOrderTreeView } from '@/features/work-orders/tree/use-work-order-tree-view'

interface WorkOrderTreeViewProps {
  /** The parent category of the menu page (spec 0439), null on the plain Commesse page. */
  parentCategoryId: number | null
}

/** The "Albero" tab of the Commesse page (spec 0445). */
export function WorkOrderTreeView({ parentCategoryId }: WorkOrderTreeViewProps) {
  const { t } = useTranslation()
  const view = useWorkOrderTreeView(parentCategoryId)
  const nodeDialog = useWorkOrderTreeNodeDialog(parentCategoryId)

  return (
    <div className="flex flex-col gap-3">
      <WorkOrderTreeLevels
        levels={view.levels}
        onLevelsChange={view.setLevels}
        sortField={view.sortField}
        onSortFieldChange={view.setSortField}
        amountsVisible={view.amountsVisible}
      />
      <WorkOrderTreeActions
        levels={view.levels}
        searchText={view.searchText}
        onSearchChange={view.setSearchText}
        onExpandAll={view.expandAll}
        onCollapseAll={view.collapseAll}
        onExportCsv={view.exportCsv}
        onRefresh={() => void view.refresh()}
        onReset={view.resetAll}
        isFetching={view.isFetching}
        generatedAt={view.generatedAt}
      />

      {view.isError ? (
        <p role="alert" className="text-sm text-destructive">
          {t('workOrders.tree.loadError')}
        </p>
      ) : view.isLoading || view.totalRow === null ? (
        <Skeleton className="min-h-64 w-full" aria-label={t('workOrders.tree.loading')} />
      ) : view.rows.length === 0 ? (
        <p className="text-sm text-muted-foreground">{t('workOrders.tree.empty')}</p>
      ) : (
        <WorkOrderTreeGrid
          rows={view.rows}
          totalRow={view.totalRow}
          amountsVisible={view.amountsVisible}
          sortField={view.sortField}
          searchText={view.searchText}
          onOpenNode={nodeDialog.openNode}
          onGridApi={view.setGridApi}
        />
      )}

      <WorkOrderTreeNodeDialog
        node={nodeDialog.node}
        rows={nodeDialog.rows}
        amountsVisible={nodeDialog.amountsVisible}
        isLoading={nodeDialog.isLoading}
        isError={nodeDialog.isError}
        onClose={nodeDialog.close}
        onOpenWorkOrder={nodeDialog.openWorkOrder}
      />
      {nodeDialog.sheet}
    </div>
  )
}
