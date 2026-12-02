import { useTranslation } from 'react-i18next'
import { Skeleton } from '@/components/ui/skeleton'
import type { TreeModule } from '@/features/tree/tree-config'
import { TreeActions } from '@/features/tree/tree-actions'
import { TreeGrid } from '@/features/tree/tree-grid'
import { TreeLevels } from '@/features/tree/tree-levels'
import { TreeNodeDialog } from '@/features/tree/tree-node-dialog'
import { useTreeNodeDialog } from '@/features/tree/use-tree-node-dialog'
import { useTreeView } from '@/features/tree/use-tree-view'

interface TreeViewProps {
  module: TreeModule
  /** The parent category of the menu page (spec 0439), null on the plain module page. */
  parentCategoryId: number | null
}

/** The "Albero" tab of Commesse, Opportunita' and Offerte (specs 0445, 0447). */
export function TreeView({ module, parentCategoryId }: TreeViewProps) {
  const { t } = useTranslation()
  const view = useTreeView(module, parentCategoryId)
  const nodeDialog = useTreeNodeDialog(module, parentCategoryId)
  const texts = `tree.modules.${module.i18nKey}`

  return (
    <div className="flex flex-col gap-3">
      <TreeLevels
        module={module}
        levels={view.levels}
        onLevelsChange={view.setLevels}
        sortField={view.sortField}
        onSortFieldChange={view.setSortField}
        metrics={view.metrics}
      />
      <TreeActions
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
          {t(`${texts}.loadError`)}
        </p>
      ) : view.isLoading || view.totalRow === null ? (
        <Skeleton className="min-h-64 w-full" aria-label={t('tree.loading')} />
      ) : view.rows.length === 0 ? (
        <p className="text-sm text-muted-foreground">{t(`${texts}.empty`)}</p>
      ) : (
        <TreeGrid
          rows={view.rows}
          totalRow={view.totalRow}
          metrics={view.metrics}
          sortField={view.sortField}
          openNodeLabel={t(`${texts}.openNode`)}
          searchText={view.searchText}
          onOpenNode={nodeDialog.openNode}
          onGridApi={view.setGridApi}
        />
      )}

      <TreeNodeDialog
        module={module}
        node={nodeDialog.node}
        rows={nodeDialog.rows}
        isLoading={nodeDialog.isLoading}
        isError={nodeDialog.isError}
        onClose={nodeDialog.close}
        onOpenRecord={nodeDialog.openRecord}
      />
      {nodeDialog.sheet}
    </div>
  )
}
