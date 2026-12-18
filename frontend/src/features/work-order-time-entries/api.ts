import { apiClient } from '@/api/client'
import type { ApiResponse } from '@/api/types'
import type { WorkOrderTimeEntries } from '@/features/work-order-time-entries/types'

/** `GET /work-orders/{id}/time-entries`: the commessa's segnatempo, per person and in total, read-only (spec 0467). */
export async function fetchWorkOrderTimeEntries(workOrderId: number): Promise<WorkOrderTimeEntries> {
  const { data } = await apiClient.get<ApiResponse<WorkOrderTimeEntries>>(`/work-orders/${workOrderId}/time-entries`)
  return data.data
}
