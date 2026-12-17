import { apiClient } from '@/api/client'
import type { ApiResponse } from '@/api/types'
import type { ExportRun } from '@/features/exports/types'
import type { ExportRunResponse } from '@/integrations/formalab/export-run/api'

const LEARNER_STATEMENTS_BASE = '/integrations/formalab/work-orders/learner-statements'

/** The selected commesse that have a learners' statement (spec 0460 D-3/D-4). */
export async function fetchEligibleWorkOrderIds(ids: readonly number[]): Promise<number[]> {
  const { data } = await apiClient.post<ApiResponse<{ work_order_ids: number[] }>>(`${LEARNER_STATEMENTS_BASE}/eligible`, { ids })
  return data.data.work_order_ids
}

/** Starts the workbook of the selected commesse in the background (`POST .../learner-statements/export`, spec 0460 D-6). */
export async function startLearnerStatements(ids: readonly number[]): Promise<ExportRun> {
  const { data } = await apiClient.post<ExportRunResponse>(`${LEARNER_STATEMENTS_BASE}/export`, { ids })
  return data.data.export_run
}
