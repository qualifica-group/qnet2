import { beforeAll, describe, expect, it, vi } from 'vitest'
import type { ReactNode } from 'react'
import { fireEvent, render, screen } from '@testing-library/react'
import { QueryClient, QueryClientProvider } from '@tanstack/react-query'
import i18n from '@/i18n'
import { TooltipProvider } from '@/components/ui/tooltip'
import { TimeEntryDayHeader } from '@/features/time-entries/days/time-entry-day-header'
import { getTodayDateKey } from '@/features/time-entries/time-entry-period'
import type { DaySummary } from '@/features/time-entries/types'

vi.mock('@/features/time-entries/api', () => ({ saveTimeEntryDayNote: vi.fn() }))

function wrapper() {
  const client = new QueryClient({ defaultOptions: { queries: { retry: false } } })
  return ({ children }: { children: ReactNode }) => (
    <QueryClientProvider client={client}>
      <TooltipProvider>{children}</TooltipProvider>
    </QueryClientProvider>
  )
}

function daySummary(overrides: Partial<DaySummary> = {}): DaySummary {
  return {
    date: '2026-09-14',
    weekday: 1,
    is_holiday: false,
    is_non_working_day: false,
    is_active: true,
    target_minutes: 480,
    total_minutes: 450,
    utilization_percentage: 93.75,
    status: 'under_target',
    day_note: null,
    absences: [],
    closure: null,
    entries: [],
    ...overrides,
  }
}

beforeAll(async () => {
  await i18n.changeLanguage('en')
})

// REQUIREMENT CHANGED (user request 2026-12-14): the day card became the header row of the period table;
// every day starts open (no "today" special case) and the chevron hides or shows the day's voci.
describe('TimeEntryDayHeader (AC-035)', () => {
  it("toggles the day's voci on its own date, telling whether they are shown", () => {
    const onToggle = vi.fn()
    const Wrapper = wrapper()
    const { rerender } = render(
      <Wrapper>
        <TimeEntryDayHeader canWrite day={daySummary()} isCollapsed={false} onCreateForDate={vi.fn()} onToggle={onToggle} />
      </Wrapper>,
    )

    const hide = screen.getByRole('button', { name: "Hide the day's time entries" })
    expect(hide).toHaveAttribute('aria-expanded', 'true')
    fireEvent.click(hide)
    expect(onToggle).toHaveBeenCalledWith('2026-09-14')

    rerender(
      <Wrapper>
        <TimeEntryDayHeader canWrite day={daySummary()} isCollapsed onCreateForDate={vi.fn()} onToggle={onToggle} />
      </Wrapper>,
    )
    expect(screen.getByRole('button', { name: "Show the day's time entries" })).toHaveAttribute('aria-expanded', 'false')
  })

  function renderHeaderOf(day: DaySummary) {
    const Wrapper = wrapper()
    render(
      <Wrapper>
        <TimeEntryDayHeader canWrite day={day} isCollapsed={false} onCreateForDate={vi.fn()} onToggle={vi.fn()} />
      </Wrapper>,
    )
  }

  // REQUIREMENT CHANGED (user request 2026-12-14, header redesign): tracked / target, percentage and the gap to
  // the target replace the "Total" line and the utilization box; the number of voci replaces the Active badge.
  it('shows the status, tracked over target, the percentage and the time still to go', () => {
    renderHeaderOf(daySummary())

    expect(screen.getByText(/Under target/i)).toBeInTheDocument()
    expect(screen.getByText('7h 30m')).toBeInTheDocument()
    expect(screen.getByText('94%')).toBeInTheDocument()
    expect(screen.getByText('30m to go')).toBeInTheDocument()
  })

  it('shows the time beyond the target on an over-target day', () => {
    renderHeaderOf(daySummary({ status: 'over_target', total_minutes: 525, utilization_percentage: 109.38 }))

    expect(screen.getByText('+45m over')).toBeInTheDocument()
  })

  // REQUIREMENT CHANGED (user request 2026-12-14): the task type chips are gone, the bar's tooltips and its
  // accessible name carry the types.
  it('counts the voci of the day and names their task types on the workload bar', () => {
    const taskType = { id: 3, name: 'Call', color: 'blue', icon: 'phone' }
    renderHeaderOf(
      daySummary({
        total_minutes: 90,
        entries: [
          { id: 1, task_type: taskType, minutes: 60 },
          { id: 2, task_type: taskType, minutes: 30 },
        ] as DaySummary['entries'],
      }),
    )

    expect(screen.getByText('2 entries')).toBeInTheDocument()
    expect(screen.queryByText('Call')).not.toBeInTheDocument()
    expect(screen.getByRole('img', { name: 'Workload of the day: Call 1h 30m' })).toBeInTheDocument()
  })

  it('marks today and a holiday', () => {
    renderHeaderOf(daySummary({ date: getTodayDateKey(), is_holiday: true }))

    expect(screen.getByText('Today')).toBeInTheDocument()
    expect(screen.getByText('Holiday')).toBeInTheDocument()
  })

  it('shows a full-day absence with its type and the full-day label (AC-021)', () => {
    const Wrapper = wrapper()
    render(
      <Wrapper>
        <TimeEntryDayHeader
          canWrite
          day={daySummary({
            status: 'no_target',
            target_minutes: 0,
            total_minutes: 0,
            absences: [{ id: 1, absence_type_name: 'Vacation', is_full_day: true, minutes: 480 }],
          })}
          isCollapsed={false}
          onCreateForDate={vi.fn()}
          onToggle={vi.fn()}
        />
      </Wrapper>,
    )

    expect(screen.getByText('Vacation - full day')).toBeInTheDocument()
    expect(screen.queryByText(/Under target/i)).not.toBeInTheDocument()
  })

  it('shows an hourly absence with its hours (AC-021)', () => {
    const Wrapper = wrapper()
    render(
      <Wrapper>
        <TimeEntryDayHeader
          canWrite
          day={daySummary({
            absences: [{ id: 2, absence_type_name: 'Permit', is_full_day: false, minutes: 120 }],
          })}
          isCollapsed={false}
          onCreateForDate={vi.fn()}
          onToggle={vi.fn()}
        />
      </Wrapper>,
    )

    expect(screen.getByText('Permit - 2h 00m')).toBeInTheDocument()
  })

  it('shows the company closure of the day by name (spec 0304 AC-017)', () => {
    const Wrapper = wrapper()
    render(
      <Wrapper>
        <TimeEntryDayHeader
          canWrite
          day={daySummary({
            status: 'no_target',
            target_minutes: 0,
            total_minutes: 0,
            is_non_working_day: true,
            closure: { name: 'Patron saint' },
          })}
          isCollapsed={false}
          onCreateForDate={vi.fn()}
          onToggle={vi.fn()}
        />
      </Wrapper>,
    )

    expect(screen.getByText('Company closure: Patron saint')).toBeInTheDocument()
  })
})

describe('TimeEntryDayHeader cost figure (spec 0460 AC-013)', () => {
  function renderHeader(day: DaySummary) {
    const Wrapper = wrapper()
    render(
      <Wrapper>
        <TimeEntryDayHeader
          canWrite
          day={day}
          isCollapsed={false}
          onCreateForDate={vi.fn()}
          onToggle={vi.fn()}
        />
      </Wrapper>,
    )
  }

  it('shows the cost of the day when the summary carries it', () => {
    renderHeader(daySummary({ cost: { total_cents: 12550, unpriced_minutes: 0 } }))

    // REQUIREMENT CHANGED (user request 2026-12-14): a compact figure, its label in the tooltip / for screen readers.
    expect(screen.getByText(/^Cost 125,50\s*€$/)).toBeInTheDocument()
    expect(screen.getByText(/^125,50\s*€$/)).toBeInTheDocument()
    expect(screen.queryByText(/without hourly cost/)).not.toBeInTheDocument()
  })

  it('names the minutes without hourly cost instead of dropping them', () => {
    renderHeader(daySummary({ cost: { total_cents: 5000, unpriced_minutes: 90 } }))

    expect(screen.getByText(/1h 30m without hourly cost/)).toBeInTheDocument()
  })

  it('shows no cost figure when the summary has none', () => {
    renderHeader(daySummary())

    expect(screen.queryByText(/^Cost/)).not.toBeInTheDocument()
    expect(screen.queryByText(/€/)).not.toBeInTheDocument()
  })
})

describe('TimeEntryDayHeader day note button (user request 2026-12-14)', () => {
  it('offers the day note as a button next to the "+", named by its tooltip phrase', () => {
    const Wrapper = wrapper()
    render(
      <Wrapper>
        <TimeEntryDayHeader canWrite day={daySummary()} isCollapsed={false} onCreateForDate={vi.fn()} onToggle={vi.fn()} />
      </Wrapper>,
    )

    const noteButton = screen.getByRole('button', { name: 'Add a note for this day' })
    const plusButton = screen.getByRole('button', { name: 'New time entry' })
    expect(noteButton.compareDocumentPosition(plusButton) & Node.DOCUMENT_POSITION_FOLLOWING).toBeTruthy()
    expect(screen.queryByRole('textbox')).not.toBeInTheDocument()
  })
})
