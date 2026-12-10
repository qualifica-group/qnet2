import { apiClient } from '@/api/client'
import { filenameFromContentDisposition, saveBlob } from '@/lib/download'
import type { ExportSortModelItem } from '@/features/exports/types'
import type { AdvancedFilterValues } from '@/features/table/advanced-filters/types'
import type { WorkOrderTypeScope } from '@/features/table/rows-types'
import type { FilterRules } from '@/features/table/types'

const COURSE_SUMMARY_URL = '/integrations/formalab/work-orders/course-summary/export'

const FALLBACK_FILENAME = 'riepilogo-corsi-formazione.xlsx'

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

/** Downloads the "Riepilogo corsi formazione" workbook (`POST .../work-orders/course-summary/export`). */
export async function downloadCourseSummary(payload: CourseSummaryExportPayload): Promise<void> {
  const response = await apiClient.post<Blob>(COURSE_SUMMARY_URL, payload, { responseType: 'blob' })
  saveBlob(response.data, filenameFromContentDisposition(response.headers['content-disposition']) ?? FALLBACK_FILENAME)
}
