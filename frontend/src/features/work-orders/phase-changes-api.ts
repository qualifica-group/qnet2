import { apiClient } from '@/api/client'
import type { ApiResponse } from '@/api/types'
import { WORK_ORDERS_DOMAIN } from '@/features/work-orders/api'
import type { WorkOrderPhaseChange, WorkOrderWorkPhase } from '@/features/work-orders/types'

/** Prefix shared by every work order's phase history query (spec 0459), for bulk invalidation. */
export const WORK_ORDER_PHASE_CHANGES_KEY_PREFIX = [WORK_ORDERS_DOMAIN, 'phase-changes'] as const

/**
 * The current phase is part of the key: every write that moves the phase (team editor, closure, status
 * change, inline edit) puts the fresh detail in the cache, so the history re-reads itself with no
 * per-writer invalidation. A save that keeps the phase writes no history row (spec 0459 D-3).
 */
export function workOrderPhaseChangesQueryKey(workOrderId: number, currentPhase: WorkOrderWorkPhase) {
  return [...WORK_ORDER_PHASE_CHANGES_KEY_PREFIX, workOrderId, currentPhase] as const
}

/** The phase changes of a work order, already ordered most recent first by the server. */
export async function fetchWorkOrderPhaseChanges(workOrderId: number): Promise<WorkOrderPhaseChange[]> {
  const { data } = await apiClient.get<ApiResponse<WorkOrderPhaseChange[]>>(
    `/work-orders/${workOrderId}/phase-changes`,
  )
  return data.data
}
