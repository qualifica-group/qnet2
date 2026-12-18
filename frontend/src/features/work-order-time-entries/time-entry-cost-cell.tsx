import { useTranslation } from 'react-i18next'
import { TD_MONEY } from '@/features/work-order-invoices/invoice-table-parts'
import { formatCostCents } from '@/features/time-entries/time-entry-format'

/** A cost cell: the amount, or a dash when the voce cannot be valued (spec 0460 D-3). */
export function TimeEntryCostCell({ cents }: { cents: number | null | undefined }) {
  const { t } = useTranslation()

  return (
    <td className={TD_MONEY}>
      {cents === null || cents === undefined ? (
        <span title={t('workOrders.timeEntries.costUnavailable')}>—</span>
      ) : (
        formatCostCents(cents)
      )}
    </td>
  )
}
