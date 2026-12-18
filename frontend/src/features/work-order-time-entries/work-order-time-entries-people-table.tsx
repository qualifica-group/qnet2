import { useTranslation } from 'react-i18next'
import {
  InvoiceTableShell,
  TD,
  TD_MONEY,
  TH_LEFT,
  TH_RIGHT,
  TotalsRow,
} from '@/features/work-order-invoices/invoice-table-parts'
import { formatCostCents, formatMinutesLabel } from '@/features/time-entries/time-entry-format'
import { TimeEntryCostCell } from '@/features/work-order-time-entries/time-entry-cost-cell'
import type { WorkOrderTimeEntryPerson, WorkOrderTimeEntryTotals } from '@/features/work-order-time-entries/types'

interface WorkOrderTimeEntriesPeopleTableProps {
  people: WorkOrderTimeEntryPerson[]
  totals: WorkOrderTimeEntryTotals
  canViewCost: boolean
}

/** Hours (and cost, with `time-entries.viewCost`) of each person on the commessa (spec 0467 D-3). */
export function WorkOrderTimeEntriesPeopleTable({ people, totals, canViewCost }: WorkOrderTimeEntriesPeopleTableProps) {
  const { t } = useTranslation()
  const totalCells = [String(totals.entries_count), formatMinutesLabel(totals.minutes)]
  if (canViewCost) {
    totalCells.push(formatCostCents(totals.cost_cents ?? 0), formatMinutesLabel(totals.unpriced_minutes ?? 0))
  }

  return (
    <InvoiceTableShell caption={t('workOrders.timeEntries.people.caption')}>
      <thead className="bg-muted/40 text-[11px] text-muted-foreground">
        <tr>
          <th scope="col" className={TH_LEFT}>{t('workOrders.timeEntries.columns.person')}</th>
          <th scope="col" className={TH_RIGHT}>{t('workOrders.timeEntries.columns.entries')}</th>
          <th scope="col" className={TH_RIGHT}>{t('workOrders.timeEntries.columns.hours')}</th>
          {canViewCost ? (
            <>
              <th scope="col" className={TH_RIGHT}>{t('workOrders.timeEntries.columns.cost')}</th>
              <th scope="col" className={TH_RIGHT}>{t('workOrders.timeEntries.columns.unpricedHours')}</th>
            </>
          ) : null}
        </tr>
      </thead>
      <tbody>
        {people.map((person) => (
          <tr key={person.user.id} className="border-t">
            <td className={TD}>{person.user.name}</td>
            <td className={TD_MONEY}>{person.entries_count}</td>
            <td className={TD_MONEY}>{formatMinutesLabel(person.minutes)}</td>
            {canViewCost ? (
              <>
                <TimeEntryCostCell cents={person.cost_cents} />
                <td className={TD_MONEY}>{person.unpriced_minutes ? formatMinutesLabel(person.unpriced_minutes) : ''}</td>
              </>
            ) : null}
          </tr>
        ))}
      </tbody>
      <tfoot>
        <TotalsRow labelSpan={1} cells={totalCells} />
      </tfoot>
    </InvoiceTableShell>
  )
}
