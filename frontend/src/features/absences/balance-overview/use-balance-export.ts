import { startAbsenceBalanceOverviewExport } from '@/features/absences/api'
import type { AbsenceBalanceOverviewFilters, BalanceExportFormat } from '@/features/absences/types'
import { useStartExport } from '@/features/exports/use-start-export'

/** Starts the export of the overview (current filters, no paging) as CSV or XLSX. */
export function useBalanceExport(filters: AbsenceBalanceOverviewFilters) {
  const { start, isStarting } = useStartExport()
  return {
    exportOverview: (format: BalanceExportFormat) => start(() => startAbsenceBalanceOverviewExport(filters, format)),
    isStarting,
  }
}
