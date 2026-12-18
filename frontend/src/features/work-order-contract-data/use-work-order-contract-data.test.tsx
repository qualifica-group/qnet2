import type { ReactNode } from 'react'
import { describe, expect, it, vi } from 'vitest'
import { renderHook, waitFor } from '@testing-library/react'
import { QueryClient, QueryClientProvider } from '@tanstack/react-query'
import { CONTRACT_DATA, PAID_LINE } from '@/features/work-order-contract-data/contract-data-fixtures'
import {
  useBulkUpdateContractDataLines,
  useUpdateContractDataLine,
} from '@/features/work-order-contract-data/use-work-order-contract-data'

vi.mock('@/features/work-order-contract-data/api', () => ({
  fetchWorkOrderContractData: vi.fn(),
  updateContractDataLine: vi.fn(() => Promise.resolve(PAID_LINE)),
  bulkUpdateContractDataLines: vi.fn(() => Promise.resolve(CONTRACT_DATA)),
}))

const WORK_ORDER_ID = 12578

function setup() {
  const queryClient = new QueryClient({ defaultOptions: { mutations: { retry: false } } })
  const invalidate = vi.spyOn(queryClient, 'invalidateQueries')
  const wrapper = ({ children }: { children: ReactNode }) => (
    <QueryClientProvider client={queryClient}>{children}</QueryClientProvider>
  )
  return { invalidate, wrapper }
}

// A status change is written as a note on the commessa (user request 2026-12-17).
describe('payment mutations refresh the commessa notes', () => {
  it('after saving one line', async () => {
    const { invalidate, wrapper } = setup()
    const { result } = renderHook(() => useUpdateContractDataLine(WORK_ORDER_ID), { wrapper })

    result.current.mutate({ quoteLineId: PAID_LINE.quote_line_id, payload: { work_order_payment_status_id: 2 } })

    await waitFor(() => expect(result.current.isSuccess).toBe(true))
    expect(invalidate).toHaveBeenCalledWith({ queryKey: ['notes', 'work-orders', WORK_ORDER_ID] })
  })

  it('after a bulk save', async () => {
    const { invalidate, wrapper } = setup()
    const { result } = renderHook(() => useBulkUpdateContractDataLines(WORK_ORDER_ID), { wrapper })

    result.current.mutate({ quote_line_ids: [PAID_LINE.quote_line_id], work_order_payment_status_id: 2 })

    await waitFor(() => expect(result.current.isSuccess).toBe(true))
    expect(invalidate).toHaveBeenCalledWith({ queryKey: ['notes', 'work-orders', WORK_ORDER_ID] })
  })
})
