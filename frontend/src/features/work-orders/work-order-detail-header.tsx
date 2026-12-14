import { useTranslation } from 'react-i18next'
import { Hammer } from 'lucide-react'
import { DetailMonogram } from '@/components/detail/detail-panel'
import { RecordCardHeader } from '@/components/detail/record-panel'
import { Badge } from '@/components/ui/badge'
import { BADGE_BASE, BADGE_COLOR_CLASSES } from '@/features/table/cell-renderers'
import { cn } from '@/lib/utils'
import { WorkOrderPhaseBadge } from '@/features/work-orders/work-order-phase-badge'
import { WorkOrderActionsMenu } from '@/features/work-orders/work-order-actions-menu'
import { WorkOrderWorkflowStatusMenu } from '@/features/work-orders/work-order-workflow-status-menu'
import type { WorkOrderDetailWithPermissions } from '@/features/work-orders/types'

const ACTIONS_CLASS = 'flex max-w-[45vw] flex-wrap items-center justify-end gap-1.5 sm:max-w-none'

/** Spec 0267: marks a work order whose lines come from several offers. */
function WorkOrderMultiQuoteBadge() {
  const { t } = useTranslation()
  return (
    <Badge variant="secondary" className={cn(BADGE_BASE, BADGE_COLOR_CLASSES.amber)}>
      {t('workOrders.detail.multiQuoteBadge')}
    </Badge>
  )
}

interface WorkOrderDetailHeaderProps {
  workOrder: WorkOrderDetailWithPermissions
  /** After a record action changed the work order (spec 0195 D-7: the host refreshes its lists). */
  onChanged?: () => void
  /** After "Elimina": the host leaves the record. Absent, no delete is offered. */
  onDeleted?: () => void
}

/**
 * Identity band of the work order record card: monogram, title, the client
 * company as subtitle (user directive 2026-11-18, it replaces the code; the
 * code only when there is no client). Like the legacy "Gestione commessa"
 * (user directives 2026-11-27): no type pill, no KPI strip, no row of action
 * buttons; top-right the "Stato lavorazione" pill that changes it (user
 * directive 2026-11-27), the status pill and the "..." menu that folds the
 * record actions (`WorkOrderActionsMenu`). The fields edit in place below.
 */
export function WorkOrderDetailHeader({ workOrder, onChanged, onDeleted }: WorkOrderDetailHeaderProps) {
  return (
    <RecordCardHeader
      media={
        <DetailMonogram name={workOrder.title} icon={<Hammer />} className="size-10 text-base [&>svg]:size-5" />
      }
      title={workOrder.title}
      legacyId={workOrder.old_id}
      subtitle={workOrder.registry?.name ?? workOrder.code}
      badges={workOrder.is_multi_quote ? <WorkOrderMultiQuoteBadge /> : undefined}
      actions={
        // Capped on phones so the two pills wrap under each other instead of squeezing the title away.
        <div className={ACTIONS_CLASS}>
          <WorkOrderWorkflowStatusMenu workOrder={workOrder} onChanged={onChanged} />
          <WorkOrderPhaseBadge phase={workOrder.status.value} />
          <WorkOrderActionsMenu workOrder={workOrder} onChanged={onChanged} onDeleted={onDeleted} />
        </div>
      }
    />
  )
}
