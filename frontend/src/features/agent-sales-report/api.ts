import { apiClient } from '@/api/client'
import type { ApiResponse } from '@/api/types'
import type { FilterRules } from '@/features/table/types'
import type { AdvancedFilterValues } from '@/features/table/advanced-filters/types'
import type { ExportRun, ExportRunDetail, ExportSortModelItem } from '@/features/exports/types'

export const AGENT_SALES_REPORT_DOMAIN = 'agent-sales-report'
export const AGENT_SALES_REPORT_PERMISSION = 'agent-sales-report.view'

/** The two synchronous workbook exports (spec 0365 D-9). */
export type AgentSalesReportExportKind = 'details' | 'lines'

/** Grid state sent to the export endpoints (the `columns` key is optional and ignored by the server). */
export interface AgentSalesReportExportPayload {
  sortModel: ExportSortModelItem[]
  filterModel: Record<string, unknown>
  search: string | null
  advancedFilters?: AdvancedFilterValues
  customFilterRules?: FilterRules | null
}

/** Starts the workbook export for the given grid state (`POST /agent-sales-report/exports/{kind}`). */
export async function startAgentSalesReportExport(
  kind: AgentSalesReportExportKind,
  payload: AgentSalesReportExportPayload,
): Promise<ExportRun> {
  const { data } = await apiClient.post<ApiResponse<ExportRunDetail>>(
    `/${AGENT_SALES_REPORT_DOMAIN}/exports/${kind}`,
    payload,
  )
  return data.data.export_run
}
