import { useQuery } from '@tanstack/react-query'
import { useAbilities } from '@/features/auth/use-abilities'
import type { ExternalExport } from '@/features/exports/use-export'
import type { TableSelection } from '@/features/table/use-bulk-actions-slot'
import { formalabExportSource } from '@/integrations/formalab/export-run/api'
import { fetchEligibleWorkOrderIds, startLearnerStatements } from '@/integrations/formalab/learner-statements-export/api'
import { formalabKeys } from '@/integrations/formalab/query-keys'

/** The file carries the commesse costs (spec 0460 D-8); the backend re-authorizes. */
const VIEW_COSTS_PERMISSION = 'work-orders.viewCosts'

export interface LearnerStatementsExportState {
  /** Whether the menu shows the entry: a selection with at least one prospetto. */
  visible: boolean
  /** The selection is still loading, or the server is still checking it: the entry waits, disabled. */
  isChecking: boolean
  /** The workbook of the selection, started and followed in the table's export sheet. */
  report: ExternalExport
}

/**
 * "Prospetto contabilità discenti" of the commesse ticked in the Commesse grid (spec 0460 D-3):
 * asks the server which of them have a prospetto, then starts the workbook of the whole selection,
 * written in the background and downloaded from the export sheet like a table export (the ones
 * without a prospetto are listed in its Riepilogo, as in the legacy).
 */
export function useLearnerStatementsExport(selection: TableSelection): LearnerStatementsExportState {
  const { can } = useAbilities()
  // Step 1: the selected work order ids, in a stable order for the query key
  const ids = selection.ids.filter((id): id is number => typeof id === 'number').sort((a, b) => a - b)
  const canViewCosts = can(VIEW_COSTS_PERMISSION)
  const allowed = ids.length > 0 && canViewCosts

  // Step 2: which of them have a prospetto (a large selection takes a while: the entry waits, disabled)
  const eligible = useQuery({
    queryKey: formalabKeys.learnerStatementsEligible(ids),
    queryFn: () => fetchEligibleWorkOrderIds(ids),
    enabled: allowed,
    retry: false,
  })
  const isChecking = canViewCosts && (selection.loading === true || (allowed && eligible.isFetching))

  return {
    visible: isChecking || (allowed && (eligible.data?.length ?? 0) > 0),
    isChecking,
    // Step 3: the workbook, followed in the export sheet
    report: { source: formalabExportSource, start: () => startLearnerStatements(ids) },
  }
}
