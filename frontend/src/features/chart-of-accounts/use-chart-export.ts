import { startChartOfAccountsExport } from '@/features/chart-of-accounts/api'
import type { ChartExportFormat } from '@/features/chart-of-accounts/types'
import { useStartExport } from '@/features/exports/use-start-export'

/** Starts the export of the whole plan as XLSX or CSV. */
export function useChartExport() {
  const { start, isStarting } = useStartExport()
  return { exportPlan: (format: ChartExportFormat) => start(() => startChartOfAccountsExport(format)), isStarting }
}
