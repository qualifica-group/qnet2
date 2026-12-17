import { useTranslation } from 'react-i18next'
import { buildExportGridState } from '@/features/exports/build-export-grid-state'
import type { ExportRun } from '@/features/exports/types'
import type { TableExportMenuContext } from '@/features/table/table-view-props'
import { startCourseSummary } from '@/integrations/formalab/course-summary/api'
import type { WorkOrderExportScope } from '@/integrations/types'

/**
 * The "Riepilogo corsi formazione" start with the Commesse grid's current state and page scope
 * (spec 0456 D-3); `useStartExport` downloads the file or follows the run in the background.
 */
export function useCourseSummaryExport(
  context: TableExportMenuContext,
  scope: WorkOrderExportScope,
): () => Promise<ExportRun> {
  const { t } = useTranslation()
  const { gridApi, columns, search, advancedFilters, customFilterRules } = context

  return () => {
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
  }
}
