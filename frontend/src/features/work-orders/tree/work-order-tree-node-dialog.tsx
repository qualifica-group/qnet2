import { useMemo } from 'react'
import { useTranslation } from 'react-i18next'
import { AgGridReact } from 'ag-grid-react'
import { AG_GRID_LOCALE_EN, AG_GRID_LOCALE_IT } from '@ag-grid-community/locale'
import { Dialog, DialogContent, DialogDescription, DialogHeader, DialogTitle } from '@/components/ui/dialog'
import { Skeleton } from '@/components/ui/skeleton'
import { setupAgGrid } from '@/components/data-table/ag-grid-setup'
import { buildDataTableTheme } from '@/components/data-table/data-table-theme'
import { useUiScale } from '@/features/appearance/ui-scale-context'
import type { WorkOrderTreeMemberRow } from '@/features/work-orders/tree/use-work-order-tree-node-dialog'
import { buildWorkOrderTreeMemberColumns } from '@/features/work-orders/tree/work-order-tree-member-columns'
import type { WorkOrderTreeMemberGridContext } from '@/features/work-orders/tree/work-order-tree-member-open-cell'
import type { WorkOrderTreeRow } from '@/features/work-orders/tree/work-order-tree-rows'

setupAgGrid()

/** The list fills most of the viewport, never below a usable height; the grid virtualizes the rows. */
const GRID_FRAME_CLASS = 'h-[60dvh] min-h-64 w-full overflow-hidden rounded-lg border border-border bg-card'

interface WorkOrderTreeNodeDialogProps {
  node: WorkOrderTreeRow | null
  rows: WorkOrderTreeMemberRow[]
  amountsVisible: boolean
  isLoading: boolean
  isError: boolean
  onClose: () => void
  onOpenWorkOrder: (id: number) => void
}

/** The popup of the commesse of one Albero node (spec 0445, D-15); the eye opens a commessa in the modal. */
export function WorkOrderTreeNodeDialog({ node, rows, amountsVisible, isLoading, isError, onClose, onOpenWorkOrder }: WorkOrderTreeNodeDialogProps) {
  const { t, i18n } = useTranslation()
  const { factor } = useUiScale()
  const theme = useMemo(() => buildDataTableTheme(factor), [factor])
  const localeText = useMemo(() => (i18n.language.startsWith('it') ? AG_GRID_LOCALE_IT : AG_GRID_LOCALE_EN), [i18n.language])
  const columnDefs = useMemo(() => buildWorkOrderTreeMemberColumns(t, amountsVisible), [t, amountsVisible])
  const context = useMemo<WorkOrderTreeMemberGridContext>(() => ({ onOpenWorkOrder }), [onOpenWorkOrder])

  return (
    <Dialog open={node !== null} onOpenChange={(open) => (open ? undefined : onClose())}>
      <DialogContent size="xl">
        <DialogHeader>
          <DialogTitle>{t('workOrders.tree.members.title', { name: node?.label ?? '' })}</DialogTitle>
          <DialogDescription>{isLoading ? t('workOrders.tree.members.loading') : t('workOrders.tree.members.count', { count: rows.length })}</DialogDescription>
        </DialogHeader>

        {isError ? (
          <p role="alert" className="text-sm text-destructive">
            {t('workOrders.tree.members.loadError')}
          </p>
        ) : isLoading ? (
          <Skeleton className="min-h-64 w-full" aria-label={t('workOrders.tree.members.loading')} />
        ) : rows.length === 0 ? (
          <p className="text-sm text-muted-foreground">{t('workOrders.tree.members.empty')}</p>
        ) : (
          <div className={GRID_FRAME_CLASS}>
            <AgGridReact<WorkOrderTreeMemberRow>
              rowData={rows}
              columnDefs={columnDefs}
              getRowId={({ data }) => String(data.id)}
              context={context}
              localeText={localeText}
              theme={theme}
              suppressContextMenu
              suppressCellFocus
            />
          </div>
        )}
      </DialogContent>
    </Dialog>
  )
}
