import { useMemo } from 'react'
import { type QueryClient, useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import type { AxiosError } from 'axios'
import type { ApiErrorResponse } from '@/api/types'
import { useForSelect, flattenForSelectPages } from '@/features/for-select/use-for-select'
import type { ForSelectItem } from '@/features/for-select/types'
import { notesKeys } from '@/features/notes/query-keys'
import {
  bulkUpdateContractDataLines,
  fetchWorkOrderContractData,
  updateContractDataLine,
} from '@/features/work-order-contract-data/api'
import { workOrderContractDataKeys } from '@/features/work-order-contract-data/query-keys'
import type {
  BulkUpdateContractLinesPayload,
  ContractDataLine,
  ContractPaymentStatusRef,
  PaymentStatusOption,
  UpdateContractLinePayload,
  WorkOrderContractData,
} from '@/features/work-order-contract-data/types'
import { WORK_ORDERS_DOMAIN } from '@/features/work-orders/api'

/** Resource segment of the payment statuses for-select. */
export const PAYMENT_STATUSES_RESOURCE = 'work-order-payment-statuses'

/** Flat for-select projection of a payment status (spec 0201): `label` carries the name. */
interface PaymentStatusForSelectItem extends ForSelectItem {
  color: string
  allows_delivery: boolean
}

export function useWorkOrderContractData(workOrderId: number) {
  return useQuery<WorkOrderContractData, AxiosError<ApiErrorResponse>>({
    queryKey: workOrderContractDataKeys.detail(workOrderId),
    queryFn: () => fetchWorkOrderContractData(workOrderId),
  })
}

interface UpdateLineVariables {
  quoteLineId: number
  payload: UpdateContractLinePayload
}

/**
 * A status change is written as a note on the commessa (user request
 * 2026-12-17): its notes are refetched, so the note shows without a reload.
 */
function invalidateWorkOrderNotes(queryClient: QueryClient, workOrderId: number): void {
  void queryClient.invalidateQueries({ queryKey: notesKeys.lists(WORK_ORDERS_DOMAIN, workOrderId) })
}

/**
 * The PATCH answers with the refreshed line: it replaces that line in the
 * cached payload, so the table updates with no refetch. Payment data never
 * enters the totals, so those stay as cached.
 */
export function useUpdateContractDataLine(workOrderId: number) {
  const queryClient = useQueryClient()
  return useMutation<ContractDataLine, AxiosError<ApiErrorResponse>, UpdateLineVariables>({
    mutationFn: ({ quoteLineId, payload }) => updateContractDataLine(workOrderId, quoteLineId, payload),
    onSuccess: (line) => {
      queryClient.setQueryData<WorkOrderContractData>(workOrderContractDataKeys.detail(workOrderId), (current) =>
        current
          ? { ...current, lines: current.lines.map((row) => (row.quote_line_id === line.quote_line_id ? line : row)) }
          : current,
      )
      invalidateWorkOrderNotes(queryClient, workOrderId)
    },
  })
}

/** Bulk save (spec 0333): the response is the whole contract data, cached as is. */
export function useBulkUpdateContractDataLines(workOrderId: number) {
  const queryClient = useQueryClient()
  return useMutation<WorkOrderContractData, AxiosError<ApiErrorResponse>, BulkUpdateContractLinesPayload>({
    mutationFn: (payload) => bulkUpdateContractDataLines(workOrderId, payload),
    onSuccess: (data) => {
      queryClient.setQueryData<WorkOrderContractData>(workOrderContractDataKeys.detail(workOrderId), data)
      invalidateWorkOrderNotes(queryClient, workOrderId)
    },
  })
}

/**
 * Active payment statuses for the editor's select. The status already on the
 * line is appended when it is no longer active (it stays saveable unchanged).
 */
export function usePaymentStatusOptions(current: ContractPaymentStatusRef | null): PaymentStatusOption[] {
  const { data } = useForSelect({ resource: PAYMENT_STATUSES_RESOURCE, search: '' })

  return useMemo(() => {
    const items = flattenForSelectPages(data?.pages) as PaymentStatusForSelectItem[]
    const options: PaymentStatusOption[] = items.map((item) => ({
      id: item.id,
      name: item.label,
      color: item.color,
      allows_delivery: item.allows_delivery,
    }))
    if (current && !options.some((option) => option.id === current.id)) {
      return [...options, current]
    }
    return options
  }, [data, current])
}
