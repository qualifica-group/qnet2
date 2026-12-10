import { useMutation } from '@tanstack/react-query'
import { useTranslation } from 'react-i18next'
import { toast } from 'sonner'
import { buildExportGridState } from '@/features/exports/build-export-grid-state'
import type { TableExportMenuContext } from '@/features/table/table-view-props'
import { downloadCourseSummary } from '@/integrations/formalab/course-summary/api'
import type { WorkOrderExportScope } from '@/integrations/types'
import { readErrorMessage } from '@/lib/download'

/**
 * Downloads the "Riepilogo corsi formazione" with the Commesse grid's current state and page
 * scope (spec 0456 D-3); a failure shows the server's message (e.g. too many commesse).
 */
export function useCourseSummaryExport(context: TableExportMenuContext, scope: WorkOrderExportScope) {
  const { t } = useTranslation()
  const { gridApi, columns, search, advancedFilters, customFilterRules } = context

  const mutation = useMutation({
    mutationFn: () => {
      // Step 1: freeze the grid state (sort, filters, search) as the export contract expects it
      const state = gridApi ? buildExportGridState({ gridApi, columns, search, t }) : null
      // Step 2: ask the server for the workbook and save it
      return downloadCourseSummary({
        sortModel: state?.sortModel ?? [],
        filterModel: state?.filterModel ?? {},
        search: state?.search ? state.search : null,
        advancedFilters,
        customFilterRules,
        productCategoryBranchId: scope.productCategoryBranchId,
        work_order_type: scope.workOrderType,
      })
    },
    onError: async (error) => {
      toast.error((await readErrorMessage(error)) ?? t('courseSummary.error', { ns: 'formalab' }))
    },
  })

  return { run: mutation.mutate, isPending: mutation.isPending }
}
