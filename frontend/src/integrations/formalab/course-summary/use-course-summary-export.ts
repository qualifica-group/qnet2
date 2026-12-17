import { useTranslation } from 'react-i18next'
import { buildExportGridState } from '@/features/exports/build-export-grid-state'
import type { ExternalExport } from '@/features/exports/use-export'
import type { TableExportMenuContext } from '@/features/table/table-view-props'
import { startCourseSummary } from '@/integrations/formalab/course-summary/api'
import { formalabExportSource } from '@/integrations/formalab/export-run/api'
import type { WorkOrderExportScope } from '@/integrations/types'

/**
 * Downloads the "Riepilogo corsi formazione" with the Commesse grid's current state and page
 * scope (spec 0456 D-3), written in the background and downloaded from the export sheet like a
 * table export; a refusal shows the server's message there (e.g. too many commesse).
 */
export function useCourseSummaryExport(context: TableExportMenuContext, scope: WorkOrderExportScope): ExternalExport {
  const { t } = useTranslation()
  const { gridApi, columns, search, advancedFilters, customFilterRules } = context

  return {
    source: formalabExportSource,
    start: () => {
      // Step 1: freeze the grid state (sort, filters, search) as the export contract expects it
      const state = gridApi ? buildExportGridState({ gridApi, columns, search, t }) : null
      // Step 2: ask the server to start the workbook
      return startCourseSummary({
        sortModel: state?.sortModel ?? [],
        filterModel: state?.filterModel ?? {},
        search: state?.search ? state.search : null,
        advancedFilters,
        customFilterRules,
        productCategoryBranchId: scope.productCategoryBranchId,
        work_order_type: scope.workOrderType,
      })
    },
  }
}
