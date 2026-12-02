import type { CustomCellRendererProps } from 'ag-grid-react'
import { useTranslation } from 'react-i18next'
import { Eye } from 'lucide-react'
import { Button } from '@/components/ui/button'
import type { WorkOrderTreeMemberRow } from '@/features/work-orders/tree/use-work-order-tree-node-dialog'

/** What the cells reach through the grid `context`. */
export interface WorkOrderTreeMemberGridContext {
  onOpenWorkOrder: (id: number) => void
}

/** The eye: opens the commessa in the modal. */
export function WorkOrderTreeMemberOpenCell({ data, context }: CustomCellRendererProps<WorkOrderTreeMemberRow, unknown, WorkOrderTreeMemberGridContext>) {
  const { t } = useTranslation()
  if (!data) {
    return null
  }
  return (
    <Button
      type="button"
      variant="ghost"
      size="icon-xs"
      aria-label={`${t('workOrders.tree.members.open')}: ${data.code}`}
      title={t('workOrders.tree.members.open')}
      onClick={() => context.onOpenWorkOrder(data.id)}
    >
      <Eye />
    </Button>
  )
}
