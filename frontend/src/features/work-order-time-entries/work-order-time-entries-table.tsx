import { useTranslation } from 'react-i18next'
import { InvoiceTableShell, TD, TD_MONEY, TH_LEFT, TH_RIGHT } from '@/features/work-order-invoices/invoice-table-parts'
import { formatMinutesLabel } from '@/features/time-entries/time-entry-format'
import { TimeEntryCostCell } from '@/features/work-order-time-entries/time-entry-cost-cell'
import type { WorkOrderTimeEntry } from '@/features/work-order-time-entries/types'
import { formatDate } from '@/lib/formatting/date-display'

interface WorkOrderTimeEntriesTableProps {
  entries: WorkOrderTimeEntry[]
  canViewCost: boolean
}

function timeRange(entry: WorkOrderTimeEntry): string {
  return entry.start_time && entry.end_time ? `${entry.start_time}–${entry.end_time}` : ''
}

/** Read-only list of the commessa's voci, newest first (spec 0467 D-4). */
export function WorkOrderTimeEntriesTable({ entries, canViewCost }: WorkOrderTimeEntriesTableProps) {
  const { t } = useTranslation()

  return (
    <InvoiceTableShell caption={t('workOrders.timeEntries.entries.caption')}>
      <thead className="bg-muted/40 text-[11px] text-muted-foreground">
        <tr>
          <th scope="col" className={TH_LEFT}>{t('workOrders.timeEntries.columns.date')}</th>
          <th scope="col" className={TH_LEFT}>{t('workOrders.timeEntries.columns.person')}</th>
          <th scope="col" className={TH_LEFT}>{t('workOrders.timeEntries.columns.type')}</th>
          <th scope="col" className={TH_LEFT}>{t('workOrders.timeEntries.columns.category')}</th>
          <th scope="col" className={TH_LEFT}>{t('workOrders.timeEntries.columns.title')}</th>
          <th scope="col" className={TH_LEFT}>{t('workOrders.timeEntries.columns.task')}</th>
          <th scope="col" className={TH_LEFT}>{t('workOrders.timeEntries.columns.stage')}</th>
          <th scope="col" className={TH_LEFT}>{t('workOrders.timeEntries.columns.time')}</th>
          <th scope="col" className={TH_RIGHT}>{t('workOrders.timeEntries.columns.hours')}</th>
          {canViewCost ? <th scope="col" className={TH_RIGHT}>{t('workOrders.timeEntries.columns.cost')}</th> : null}
          <th scope="col" className={TH_LEFT}>{t('workOrders.timeEntries.columns.notes')}</th>
        </tr>
      </thead>
      <tbody>
        {entries.map((entry) => (
          <tr key={entry.id} className="border-t align-top">
            <td className={`${TD} whitespace-nowrap`}>{formatDate(entry.date)}</td>
            <td className={`${TD} whitespace-nowrap`}>{entry.user.name}</td>
            <td className={TD}>{entry.task_type?.name ?? ''}</td>
            <td className={TD}>{entry.task_category?.name ?? ''}</td>
            <td className={TD}>{entry.title ?? ''}</td>
            <td className={TD}>{entry.task?.title ?? ''}</td>
            <td className={TD}>{entry.work_order_stage?.name ?? ''}</td>
            <td className={`${TD} whitespace-nowrap tabular-nums`}>{timeRange(entry)}</td>
            <td className={`${TD_MONEY} whitespace-nowrap`}>{formatMinutesLabel(entry.minutes)}</td>
            {canViewCost ? <TimeEntryCostCell cents={entry.cost_cents} /> : null}
            <td className={TD}>
              <span className="line-clamp-2 max-w-64" title={entry.notes ?? undefined}>
                {entry.notes ?? ''}
              </span>
            </td>
          </tr>
        ))}
      </tbody>
    </InvoiceTableShell>
  )
}
