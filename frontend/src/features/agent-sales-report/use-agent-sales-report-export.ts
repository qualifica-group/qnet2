import { useState } from 'react'
import { useTranslation } from 'react-i18next'
import { buildExportGridState } from '@/features/exports/build-export-grid-state'
import { startAgentSalesReportExport, type AgentSalesReportExportKind } from '@/features/agent-sales-report/api'
import { useStartExport } from '@/features/exports/use-start-export'
import type { TableExportMenuContext } from '@/features/table/table-view-props'

/**
 * Starts the Dettagli / Righe dettaglio exports with the grid's current state;
 * `useStartExport` owns the download, the background notice and the failures.
 */
export function useAgentSalesReportExport(context: TableExportMenuContext) {
  const { t } = useTranslation()
  const { gridApi, columns, search, advancedFilters, customFilterRules } = context
  const { start, isStarting } = useStartExport()
  const [pendingKind, setPendingKind] = useState<AgentSalesReportExportKind | null>(null)

  const run = (kind: AgentSalesReportExportKind) => {
    // Step 1: freeze the grid state (sort, filters, search) as the export contract expects it
    const state = gridApi ? buildExportGridState({ gridApi, columns, search, t }) : null
    // Step 2: start the run
    setPendingKind(kind)
    start(() =>
      startAgentSalesReportExport(kind, {
        sortModel: state?.sortModel ?? [],
        filterModel: state?.filterModel ?? {},
        search: state?.search ? state.search : null,
        advancedFilters,
        customFilterRules,
      }),
    )
  }

  return { run, isPending: isStarting, pendingKind }
}
