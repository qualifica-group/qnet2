import { apiClient } from '@/api/client'
import type { ApiResponse } from '@/api/types'
import type { FilterViewRecipient, FilterViewVisibility } from '@/features/table/types'
import type { RequestReportRowMode } from '@/features/request-management/report-api'

/**
 * The report selection a saved filter keeps (spec 0454 D-2), in the payload's
 * normalized shape: `null` = every operator / every site, so a filter saved
 * on "all" keeps including the ones added later. The period is not saved.
 */
export interface ReportFilterViewFilters {
  category_keys: string[]
  row_mode: RequestReportRowMode
  operator_keys: string[] | null
  site_keys: string[] | null
}

/** One saved statistics filter, as `ReportFilterViewResource` returns it. */
export interface ReportFilterView {
  id: number
  name: string
  filters: ReportFilterViewFilters
  visibility: FilterViewVisibility
  owned: boolean
  /** Only for another user's shared filter: who shared it. */
  owner_name: string | null
  /** Spec 0455 D-7: the recipients of a `users` filter, only for its owner. */
  recipients: FilterViewRecipient[]
}

export interface ReportFilterViewInput {
  name: string
  visibility: FilterViewVisibility
  /** Spec 0455: required with `visibility: 'users'`. */
  recipient_ids?: number[]
  filters: ReportFilterViewFilters
}

/** The actor's own filters first, then the others' visible ones, each by name. */
export async function fetchReportFilterViews(basePath: string): Promise<ReportFilterView[]> {
  const { data } = await apiClient.get<ApiResponse<ReportFilterView[]>>(`${basePath}/report/filter-views`)
  return data.data
}

/** Saves a filter owned by the actor; `shared`/`users` need `table-filter-views.publish`. */
export async function createReportFilterView(basePath: string, input: ReportFilterViewInput): Promise<ReportFilterView> {
  const { data } = await apiClient.post<ApiResponse<ReportFilterView>>(`${basePath}/report/filter-views`, input)
  return data.data
}

/** Deletes a filter; owner only (server-side policy). */
export async function deleteReportFilterView(basePath: string, id: number): Promise<void> {
  await apiClient.delete(`${basePath}/report/filter-views/${id}`)
}
