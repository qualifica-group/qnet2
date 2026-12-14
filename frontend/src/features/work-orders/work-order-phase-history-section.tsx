import { useTranslation } from 'react-i18next'
import { History } from 'lucide-react'
import { RecordSection } from '@/components/detail/record-panel'
import { Skeleton } from '@/components/ui/skeleton'
import { formatDate, formatDateTime } from '@/lib/formatting/date-display'
import { useWorkOrderPhaseChanges } from '@/features/work-orders/use-work-order-phase-changes'
import { WorkOrderPhaseBadge } from '@/features/work-orders/work-order-phase-badge'
import type { WorkOrderPhaseChange, WorkOrderWorkPhase } from '@/features/work-orders/types'

const DATE_ONLY_LENGTH = 10

/** A `legacy_date` row carries only the day (midnight UTC): shown as a date, cut on the string so no time zone shifts it. */
function changedAtLabel(change: WorkOrderPhaseChange): string {
  return change.origin === 'legacy_date' ? formatDate(change.changed_at.slice(0, DATE_ONLY_LENGTH)) : formatDateTime(change.changed_at)
}

function PhaseChangeItem({ change }: { change: WorkOrderPhaseChange }) {
  const { t } = useTranslation()

  return (
    <li className="flex flex-col gap-1 py-2 text-xs first:pt-0 last:pb-0">
      <div className="flex flex-wrap items-center gap-x-2 gap-y-1">
        <span className="tabular-nums text-muted-foreground">{changedAtLabel(change)}</span>
        {change.from_phase === null ? (
          <span className="font-medium">{t('workOrders.phaseHistory.created')}</span>
        ) : (
          <>
            <WorkOrderPhaseBadge phase={change.from_phase} />
            <span aria-hidden="true">&rarr;</span>
          </>
        )}
        <WorkOrderPhaseBadge phase={change.to_phase} />
      </div>
      <div className="flex flex-wrap items-center gap-x-2 text-muted-foreground">
        {change.changed_by ? <span>{change.changed_by.name}</span> : null}
        {change.origin !== 'app' ? <span className="italic">{t(`enums.work_order_phase_change_origin.${change.origin}`)}</span> : null}
      </div>
    </li>
  )
}

interface WorkOrderPhaseHistorySectionProps {
  workOrderId: number
  /** Part of the query key: a phase move re-reads the history (see `workOrderPhaseChangesQueryKey`). */
  currentPhase: WorkOrderWorkPhase
}

/**
 * "Storico stati" (spec 0459 D-4): the phase changes of the commessa, most
 * recent first, each with date, from -> to phase, user and, when not recorded
 * live by the app, where the date comes from. Read-only.
 */
export function WorkOrderPhaseHistorySection({ workOrderId, currentPhase }: WorkOrderPhaseHistorySectionProps) {
  const { t } = useTranslation()
  const { changes, isLoading, isError } = useWorkOrderPhaseChanges(workOrderId, currentPhase)

  return (
    <RecordSection title={t('workOrders.phaseHistory.title')} icon={<History />}>
      {isLoading ? (
        <Skeleton className="h-8 w-full" />
      ) : isError ? (
        <p role="alert" className="text-xs text-destructive">
          {t('workOrders.phaseHistory.loadError')}
        </p>
      ) : changes.length === 0 ? (
        <p className="text-xs text-muted-foreground">{t('workOrders.phaseHistory.empty')}</p>
      ) : (
        <ul className="flex flex-col divide-y">
          {changes.map((change) => (
            <PhaseChangeItem key={change.id} change={change} />
          ))}
        </ul>
      )}
    </RecordSection>
  )
}
