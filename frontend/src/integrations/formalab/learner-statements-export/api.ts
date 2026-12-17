import { apiClient } from '@/api/client'
import type { ApiResponse } from '@/api/types'
import { filenameFromContentDisposition, saveBlob } from '@/lib/download'

const LEARNER_STATEMENTS_BASE = '/integrations/formalab/work-orders/learner-statements'

const FALLBACK_FILENAME = 'prospetto-contabile-discenti.xlsx'

/** The selected commesse that have a learners' statement (spec 0460 D-3/D-4). */
export async function fetchEligibleWorkOrderIds(ids: readonly number[]): Promise<number[]> {
  const { data } = await apiClient.post<ApiResponse<{ work_order_ids: number[] }>>(`${LEARNER_STATEMENTS_BASE}/eligible`, { ids })
  return data.data.work_order_ids
}

/** Downloads the workbook of the selected commesse (`POST .../learner-statements/export`, spec 0460 D-6). */
export async function downloadLearnerStatements(ids: readonly number[]): Promise<void> {
  const response = await apiClient.post<Blob>(`${LEARNER_STATEMENTS_BASE}/export`, { ids }, { responseType: 'blob' })
  saveBlob(response.data, filenameFromContentDisposition(response.headers['content-disposition']) ?? FALLBACK_FILENAME)
}
