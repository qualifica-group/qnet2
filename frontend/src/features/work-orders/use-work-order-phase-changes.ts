import { useQuery } from '@tanstack/react-query'
import { fetchWorkOrderPhaseChanges, workOrderPhaseChangesQueryKey } from '@/features/work-orders/phase-changes-api'
import type { WorkOrderPhaseChange, WorkOrderWorkPhase } from '@/features/work-orders/types'

const EMPTY_CHANGES: WorkOrderPhaseChange[] = []

/** The phase history of a work order (spec 0459 D-4). */
export function useWorkOrderPhaseChanges(workOrderId: number, currentPhase: WorkOrderWorkPhase) {
  const query = useQuery({
    queryKey: workOrderPhaseChangesQueryKey(workOrderId, currentPhase),
    queryFn: () => fetchWorkOrderPhaseChanges(workOrderId),
  })

  return { changes: query.data ?? EMPTY_CHANGES, isLoading: query.isLoading, isError: query.isError }
}
