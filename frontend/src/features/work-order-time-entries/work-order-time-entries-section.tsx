import type { ReactNode } from 'react'
import { useTranslation } from 'react-i18next'
import { Button } from '@/components/ui/button'
import { Skeleton } from '@/components/ui/skeleton'
import { EmptyTableMessage } from '@/features/work-order-invoices/invoice-table-parts'
import { formatCostCents, formatMinutesLabel } from '@/features/time-entries/time-entry-format'
import { useWorkOrderTimeEntries } from '@/features/work-order-time-entries/use-work-order-time-entries'
import { WorkOrderTimeEntriesPeopleTable } from '@/features/work-order-time-entries/work-order-time-entries-people-table'
import { WorkOrderTimeEntriesTable } from '@/features/work-order-time-entries/work-order-time-entries-table'
import type { WorkOrderTimeEntries } from '@/features/work-order-time-entries/types'

interface WorkOrderTimeEntriesSectionProps {
  workOrderId: number
}

/** Body of the "Segnatempo" tab of Amministrazione (spec 0467); the caller mounts it only with `view_invoices`. */
export function WorkOrderTimeEntriesSection({ workOrderId }: WorkOrderTimeEntriesSectionProps) {
  const { t } = useTranslation()
  const query = useWorkOrderTimeEntries(workOrderId)

  return (
    <div className="p-4">
      {query.isPending ? (
        <div role="status" aria-label={t('workOrders.timeEntries.loading')} className="flex flex-col gap-2">
          <Skeleton className="h-8 w-full" />
          <Skeleton className="h-16 w-full" />
        </div>
      ) : query.isError ? (
        <div role="alert" className="flex items-center gap-3 text-sm text-destructive">
          {t('workOrders.timeEntries.loadError')}
          <Button type="button" variant="outline" size="sm" className="bg-card" onClick={() => void query.refetch()}>
            {t('common.retry')}
          </Button>
        </div>
      ) : query.data.entries.length === 0 ? (
        <EmptyTableMessage message={t('workOrders.timeEntries.empty')} />
      ) : (
        <WorkOrderTimeEntriesContent data={query.data} />
      )}
    </div>
  )
}

function WorkOrderTimeEntriesContent({ data }: { data: WorkOrderTimeEntries }) {
  const { t } = useTranslation()
  const { totals, can_view_cost: canViewCost } = data
  const unpricedMinutes = totals.unpriced_minutes ?? 0

  return (
    <div className="flex flex-col gap-4">
      <dl className="flex flex-wrap gap-2">
        <SummaryStat label={t('workOrders.timeEntries.summary.hours')} value={formatMinutesLabel(totals.minutes)} />
        <SummaryStat label={t('workOrders.timeEntries.summary.entries')} value={String(totals.entries_count)} />
        <SummaryStat label={t('workOrders.timeEntries.summary.people')} value={String(totals.people_count)} />
        {canViewCost ? (
          <SummaryStat
            label={t('workOrders.timeEntries.summary.cost')}
            value={formatCostCents(totals.cost_cents ?? 0)}
            hint={
              unpricedMinutes > 0
                ? t('workOrders.timeEntries.summary.unpriced', { hours: formatMinutesLabel(unpricedMinutes) })
                : null
            }
          />
        ) : null}
      </dl>
      <section className="flex flex-col gap-2">
        <h3 className="text-xs font-semibold">{t('workOrders.timeEntries.people.title')}</h3>
        <WorkOrderTimeEntriesPeopleTable people={data.people} totals={totals} canViewCost={canViewCost} />
      </section>
      <section className="flex flex-col gap-2">
        <h3 className="text-xs font-semibold">{t('workOrders.timeEntries.entries.title')}</h3>
        <WorkOrderTimeEntriesTable entries={data.entries} canViewCost={canViewCost} />
      </section>
    </div>
  )
}

function SummaryStat({ label, value, hint }: { label: string; value: string; hint?: ReactNode }) {
  return (
    <div className="min-w-28 rounded-lg border bg-card px-3 py-2">
      <dt className="text-[11px] text-muted-foreground">{label}</dt>
      <dd className="text-sm font-semibold tabular-nums">{value}</dd>
      {hint ? <dd className="text-[11px] text-muted-foreground">{hint}</dd> : null}
    </div>
  )
}
