import { useQuery } from '@tanstack/react-query'
import type { AxiosError } from 'axios'
import type { ApiErrorResponse } from '@/api/types'
import { fetchWorkOrderTimeEntries } from '@/features/work-order-time-entries/api'
import { workOrderTimeEntryKeys } from '@/features/work-order-time-entries/query-keys'
import type { WorkOrderTimeEntries } from '@/features/work-order-time-entries/types'

export function useWorkOrderTimeEntries(workOrderId: number) {
  return useQuery<WorkOrderTimeEntries, AxiosError<ApiErrorResponse>>({
    queryKey: workOrderTimeEntryKeys.list(workOrderId),
    queryFn: () => fetchWorkOrderTimeEntries(workOrderId),
  })
}
