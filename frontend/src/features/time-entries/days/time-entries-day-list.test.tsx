import { beforeAll, describe, expect, it, vi } from 'vitest'
import { fireEvent, render, screen } from '@testing-library/react'
import i18n from '@/i18n'
import { TimeEntriesDayList } from '@/features/time-entries/days/time-entries-day-list'
import type { DaySummary } from '@/features/time-entries/types'

// The table is covered by its own suite; here it only reports which days it was told to collapse.
vi.mock('@/features/time-entries/days/time-entries-period-table', () => ({
  TimeEntriesPeriodTable: ({ collapsedDates }: { collapsedDates: ReadonlySet<string> }) => (
    <p>collapsed: {[...collapsedDates].join(',') || 'none'}</p>
  ),
  TimeEntriesPeriodTableSkeleton: () => null,
}))

vi.mock('@/features/time-entries/days/time-entries-sorting-dialog', () => ({
  TimeEntriesSortingDialog: () => <button type="button">Sorting</button>,
}))

const DAYS = [{ date: '2026-12-14' }, { date: '2026-12-13' }] as DaySummary[]

function renderList(days: DaySummary[]) {
  render(
    <TimeEntriesDayList
      canViewCost={false}
      canWrite
      days={days}
      hasNextPage={false}
      isError={false}
      isFetchingNextPage={false}
      isLoading={false}
      onCreateForDate={vi.fn()}
      onEditEntry={vi.fn()}
      onLoadMore={vi.fn()}
      onSortChange={vi.fn()}
      sortBy="date"
      sortDirection="desc"
    />,
  )
}

beforeAll(async () => {
  await i18n.changeLanguage('en')
})

describe('TimeEntriesDayList collapse all / expand all (user request 2026-12-14)', () => {
  it('collapses every day from the button next to Sorting, then expands them all again', () => {
    renderList(DAYS)
    expect(screen.getByText('collapsed: none')).toBeInTheDocument()

    fireEvent.click(screen.getByRole('button', { name: 'Collapse all' }))
    expect(screen.getByText('collapsed: 2026-12-14,2026-12-13')).toBeInTheDocument()

    fireEvent.click(screen.getByRole('button', { name: 'Expand all' }))
    expect(screen.getByText('collapsed: none')).toBeInTheDocument()
  })

  it('shows no bulk button when there are no days', () => {
    renderList([])

    expect(screen.queryByRole('button', { name: 'Collapse all' })).not.toBeInTheDocument()
  })
})
