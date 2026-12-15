import { useMutation, useQuery } from '@tanstack/react-query'
import { useTranslation } from 'react-i18next'
import { toast } from 'sonner'
import { useAbilities } from '@/features/auth/use-abilities'
import type { TableSelection } from '@/features/table/use-bulk-actions-slot'
import {
  downloadLearnerStatements,
  fetchEligibleWorkOrderIds,
  selectionRefusal,
} from '@/integrations/formalab/learner-statements-export/api'
import { formalabKeys } from '@/integrations/formalab/query-keys'
import { readErrorMessage } from '@/lib/download'

/** The file carries the commesse costs (spec 0460 D-8); the backend re-authorizes. */
const VIEW_COSTS_PERMISSION = 'work-orders.viewCosts'

export interface LearnerStatementsExportState {
  /** Whether the menu shows the entry: a selection with at least one prospetto, or a refusal to explain. */
  visible: boolean
  /** Why the entry is disabled (the server refused the selection, e.g. too many commesse). */
  refusal: string | null
  isPending: boolean
  run: () => void
}

/**
 * "Prospetto contabilità discenti" of the commesse ticked in the Commesse grid (spec 0460 D-3):
 * asks the server which of them have a prospetto, then downloads the workbook of the whole
 * selection (the ones without a prospetto are listed in its Riepilogo, as in the legacy).
 */
export function useLearnerStatementsExport(selection: TableSelection): LearnerStatementsExportState {
  const { t } = useTranslation('formalab')
  const { can } = useAbilities()
  // Step 1: the selected work order ids, in a stable order for the query key
  const ids = selection.ids.filter((id): id is number => typeof id === 'number').sort((a, b) => a - b)
  const allowed = ids.length > 0 && can(VIEW_COSTS_PERMISSION)

  // Step 2: which of them have a prospetto
  const eligible = useQuery({
    queryKey: formalabKeys.learnerStatementsEligible(ids),
    queryFn: () => fetchEligibleWorkOrderIds(ids),
    enabled: allowed,
    retry: false,
  })

  // Step 3: the download, a failure shows the server's message
  const mutation = useMutation({
    mutationFn: () => downloadLearnerStatements(ids),
    onError: async (error) => {
      toast.error((await readErrorMessage(error)) ?? t('learnerStatementsExport.error'))
    },
  })

  const refusal = allowed ? selectionRefusal(eligible.error) : null

  return {
    visible: allowed && (refusal !== null || (eligible.data?.length ?? 0) > 0),
    refusal,
    isPending: mutation.isPending,
    run: mutation.mutate,
  }
}
