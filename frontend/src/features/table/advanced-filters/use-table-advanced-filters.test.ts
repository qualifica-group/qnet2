// @vitest-environment jsdom
import { describe, expect, it, vi } from 'vitest'
import { renderHook } from '@testing-library/react'
import { useTableAdvancedFilters } from '@/features/table/advanced-filters/use-table-advanced-filters'
import type { AdvancedFilterDescriptor } from '@/features/table/advanced-filters/types'

vi.mock('@/features/table/use-table-filters', () => ({
  useSaveTableFilters: () => ({ mutate: vi.fn(), isPending: false }),
}))

function descriptor(name: string): AdvancedFilterDescriptor {
  return { name, label: name, type: 'enum', order: 0, required: true, visible: true, width: 'md', multiple: false, defaultValue: 'mine' }
}

const DESCRIPTORS = [descriptor('assignment'), descriptor('registry')]
const HIDDEN = ['assignment']

describe('useTableAdvancedFilters', () => {
  it('offers every filter of the domain by default', () => {
    const { result } = renderHook(() =>
      useTableAdvancedFilters({ domain: 'work-orders', descriptors: DESCRIPTORS, applied: null, onApplied: vi.fn() }),
    )

    expect(result.current.descriptors.map(({ name }) => name)).toEqual(['assignment', 'registry'])
  })

  it('drops the hidden filters, so a persisted value of theirs is never sent', () => {
    const { result } = renderHook(() =>
      useTableAdvancedFilters({
        domain: 'work-orders',
        descriptors: DESCRIPTORS,
        applied: { assignment: 'all' },
        onApplied: vi.fn(),
        hidden: HIDDEN,
      }),
    )

    expect(result.current.descriptors.map(({ name }) => name)).toEqual(['registry'])
    expect(result.current.filters.getApplied()).toEqual({})
  })

  it('shows the page filter with the page value, never sends it and hands its changes to the page', () => {
    const onChange = vi.fn()
    const pageFilter = { name: 'assignment', value: 'team', onChange }
    const { result } = renderHook(() =>
      useTableAdvancedFilters({
        domain: 'work-orders',
        descriptors: DESCRIPTORS,
        applied: { assignment: 'all', registry: 'all' },
        onApplied: vi.fn(),
        pageFilter,
      }),
    )
    const [assignment] = result.current.descriptors

    expect(result.current.descriptors.map(({ name }) => name)).toEqual(['assignment', 'registry'])
    expect(result.current.filters.draft.assignment).toBe('team')
    expect(result.current.filters.getApplied()).toEqual({ registry: 'all' })
    expect(result.current.filters.isFieldInvalid(assignment)).toBe(false)

    result.current.filters.setFieldValue('assignment', 'mine')

    expect(onChange).toHaveBeenCalledWith('mine')
    expect(result.current.filters.draft.assignment).toBe('team')
  })
})
