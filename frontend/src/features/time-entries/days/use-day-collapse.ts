/**
 * Which days of the period table show their voci (user requests 2026-12-14):
 * every day starts open, a day's own chevron flips it, and "Comprimi tutto" /
 * "Espandi tutto" set the default for every day, the ones loaded later by the
 * infinite scroll included, and drop the single-day flips.
 */

import { useCallback, useMemo, useState } from 'react'
import type { DaySummary } from '@/features/time-entries/types'

interface DayCollapseState {
  collapsedByDefault: boolean
  /** Days flipped one by one, away from the default. */
  flipped: ReadonlySet<string>
}

const INITIAL_STATE: DayCollapseState = { collapsedByDefault: false, flipped: new Set() }

export interface UseDayCollapseResult {
  collapsedDates: ReadonlySet<string>
  /** Every loaded day is collapsed: the bulk command offers to expand them all. */
  isAllCollapsed: boolean
  toggleDay: (date: string) => void
  toggleAll: () => void
}

/** Returns a copy of `current` with `value` added, or removed when it was there. */
export function toggleInSet<T>(current: ReadonlySet<T>, value: T): ReadonlySet<T> {
  const next = new Set(current)
  if (!next.delete(value)) {
    next.add(value)
  }
  return next
}

export function useDayCollapse(days: DaySummary[]): UseDayCollapseResult {
  const [state, setState] = useState<DayCollapseState>(INITIAL_STATE)

  const collapsedDates = useMemo(
    () => new Set(days.filter((day) => state.collapsedByDefault !== state.flipped.has(day.date)).map((day) => day.date)),
    [days, state],
  )
  const isAllCollapsed = days.length > 0 && collapsedDates.size === days.length

  const toggleDay = useCallback((date: string) => {
    setState((current) => ({ ...current, flipped: toggleInSet(current.flipped, date) }))
  }, [])
  const toggleAll = useCallback(() => {
    setState({ collapsedByDefault: !isAllCollapsed, flipped: new Set() })
  }, [isAllCollapsed])

  return { collapsedDates, isAllCollapsed, toggleDay, toggleAll }
}
