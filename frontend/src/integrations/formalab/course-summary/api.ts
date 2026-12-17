import { apiClient } from '@/api/client'
import type { ApiResponse } from '@/api/types'
import type { ExportRun, ExportSortModelItem } from '@/features/exports/types'
import type { ExportRunResponse } from '@/integrations/formalab/export-run/api'
import type { AdvancedFilterValues } from '@/features/table/advanced-filters/types'
import type { WorkOrderTypeScope } from '@/features/table/rows-types'
import type { FilterRules } from '@/features/table/types'

const COURSE_SUMMARY_BASE = '/integrations/formalab/work-orders/course-summary'

/** The Commesse grid state and page scope the report selects its rows with (spec 0456). */
export interface CourseSummaryExportPayload {
  sortModel: ExportSortModelItem[]
  filterModel: Record<string, unknown>
  search: string | null
  advancedFilters: AdvancedFilterValues
  customFilterRules: FilterRules | null
  productCategoryBranchId: number | null
  work_order_type: WorkOrderTypeScope | null
}

/** Starts the "Riepilogo corsi formazione" workbook in the background (`POST .../work-orders/course-summary/export`). */
export async function startCourseSummary(payload: CourseSummaryExportPayload): Promise<ExportRun> {
  const { data } = await apiClient.post<ExportRunResponse>(`${COURSE_SUMMARY_BASE}/export`, payload)
  return data.data.export_run
}

/** The training parent categories (roots linked to Formalab): only their pages offer the summary (spec 0456 D-8). */
export async function fetchCourseSummaryCategories(): Promise<number[]> {
  const { data } = await apiClient.get<ApiResponse<{ root_ids: number[] }>>(`${COURSE_SUMMARY_BASE}/categories`)
  return data.data.root_ids
}
