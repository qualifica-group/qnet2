import { describe, expect, it, vi } from 'vitest'
import type { ReactNode } from 'react'
import { act, render, renderHook, screen } from '@testing-library/react'
import { QueryClient, QueryClientProvider } from '@tanstack/react-query'
import { useBulkActionsSlot } from '@/features/table/use-bulk-actions-slot'

// The delete flow needs the confirm dialog provider and plays no part in the selection column.
vi.mock('@/features/table/use-bulk-delete', () => ({
  useBulkDelete: () => ({ runBulkDelete: vi.fn(), isDeleting: false }),
}))

/** Spec 0460 AC-008: a grid can keep its checkboxes without any bulk action (the Commesse export menu). */

function wrapper({ children }: { children: ReactNode }) {
  return <QueryClientProvider client={new QueryClient()}>{children}</QueryClientProvider>
}

describe('useBulkActionsSlot selection column', () => {
  it.each([
    [false, false],
    [true, true],
  ])('with enableRowSelection=%s and no bulk action enables selection: %s', (enableRowSelection, expected) => {
    const { result } = renderHook(
      () => useBulkActionsSlot({ domain: 'work-orders', gridApi: null, actions: [], refresh: () => undefined, enableRowSelection }),
      { wrapper },
    )

    expect(result.current.enableSelection).toBe(expected)
    expect(result.current.selection).toEqual({ ids: [], rows: [] })
  })
})

describe('useBulkActionsSlot while a "select all" loads its rows', () => {
  it('shows a disabled button instead of the actions', () => {
    const getBulkActions = () => [{ key: 'export', label: 'Esporta', onSelect: () => undefined }]
    const { result } = renderHook(
      () => useBulkActionsSlot({ domain: 'work-orders', gridApi: null, actions: [], refresh: () => undefined, getBulkActions }),
      { wrapper },
    )

    act(() => result.current.onSelectionChanged({ ids: [], rows: [], loading: true }))
    render(<>{result.current.bulkActionsSlot}</>)

    expect(screen.getByRole('button', { name: 'table.selectingAll' })).toBeDisabled()
  })
})
