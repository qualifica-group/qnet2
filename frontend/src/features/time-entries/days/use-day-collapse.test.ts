// @vitest-environment jsdom
import { describe, expect, it } from 'vitest'
import { act, renderHook } from '@testing-library/react'
import { toggleInSet, useDayCollapse } from '@/features/time-entries/days/use-day-collapse'
import type { DaySummary } from '@/features/time-entries/types'

function days(...dates: string[]): DaySummary[] {
  return dates.map((date) => ({ date }) as DaySummary)
}

describe('useDayCollapse (user requests 2026-12-14)', () => {
  it('starts with every day open and flips a single day', () => {
    const { result } = renderHook(() => useDayCollapse(days('2026-12-14', '2026-12-13')))

    expect(result.current.collapsedDates.size).toBe(0)
    act(() => result.current.toggleDay('2026-12-14'))

    expect([...result.current.collapsedDates]).toEqual(['2026-12-14'])
    expect(result.current.isAllCollapsed).toBe(false)
  })

  it('collapses every day, the ones loaded later too, then expands them all again', () => {
    const { result, rerender } = renderHook(({ loaded }) => useDayCollapse(loaded), {
      initialProps: { loaded: days('2026-12-14', '2026-12-13') },
    })
    act(() => result.current.toggleDay('2026-12-14'))

    act(() => result.current.toggleAll())
    expect(result.current.isAllCollapsed).toBe(true)

    rerender({ loaded: days('2026-12-14', '2026-12-13', '2026-12-12') })
    expect(result.current.collapsedDates.has('2026-12-12')).toBe(true)
    expect(result.current.isAllCollapsed).toBe(true)

    act(() => result.current.toggleAll())
    expect(result.current.collapsedDates.size).toBe(0)
  })

  it('offers to expand all only when every loaded day is collapsed', () => {
    const { result } = renderHook(() => useDayCollapse(days('2026-12-14', '2026-12-13')))
    act(() => result.current.toggleDay('2026-12-14'))
    act(() => result.current.toggleDay('2026-12-13'))

    expect(result.current.isAllCollapsed).toBe(true)
  })
})

describe('toggleInSet', () => {
  it('adds a missing value and removes a present one, leaving the input untouched', () => {
    const start: ReadonlySet<number> = new Set([1])

    expect([...toggleInSet(start, 2)]).toEqual([1, 2])
    expect([...toggleInSet(start, 1)]).toEqual([])
    expect([...start]).toEqual([1])
  })
})
