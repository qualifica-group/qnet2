import { beforeAll, describe, expect, it } from 'vitest'
import { render, screen } from '@testing-library/react'
import i18n from '@/i18n'
import { TeamMemberActivity } from '@/features/time-entries/team/team-member-activity'
import type { TeamMemberActivity as TeamMemberActivityData } from '@/features/time-entries/types'

function activity(overrides: Partial<TeamMemberActivityData> = {}): TeamMemberActivityData {
  return {
    tracked_minutes: 450,
    tracked_days: 4,
    entry_count: 9,
    work_order_entry_count: 6,
    work_order_entry_percentage: 67,
    missing_note_count: 2,
    ...overrides,
  }
}

beforeAll(async () => {
  await i18n.changeLanguage('en')
})

describe('TeamMemberActivity (spec 0460 D-6)', () => {
  it('shows hours, days, entries, entries on a work order with the share, and the notes to complete', () => {
    render(<TeamMemberActivity activity={activity()} />)

    expect(screen.getByText('7h 30m')).toBeInTheDocument()
    expect(screen.getByText('tracked')).toBeInTheDocument()
    expect(screen.getByText('4')).toBeInTheDocument()
    expect(screen.getByText('days with entries')).toBeInTheDocument()
    expect(screen.getByText('9')).toBeInTheDocument()
    expect(screen.getByText('entries')).toBeInTheDocument()
    expect(screen.getByText('6 (67%)')).toBeInTheDocument()
    expect(screen.getByText('with work order')).toBeInTheDocument()
    expect(screen.getByText('2')).toBeInTheDocument()
    expect(screen.getByText('notes to complete')).toBeInTheDocument()
  })

  it('shows the count alone when the percentage is null (no entries)', () => {
    render(
      <TeamMemberActivity
        activity={activity({ entry_count: 0, work_order_entry_count: 0, work_order_entry_percentage: null })}
      />,
    )

    expect(screen.getByText('with work order').parentElement).toHaveTextContent(/^0\s*with work order$/)
    expect(screen.queryByText(/%/)).not.toBeInTheDocument()
  })

  it('uses the singular labels for a single day, entry and note', () => {
    render(
      <TeamMemberActivity
        activity={activity({ tracked_days: 1, entry_count: 1, work_order_entry_count: 1, missing_note_count: 1 })}
      />,
    )

    expect(screen.getByText('day with entries')).toBeInTheDocument()
    expect(screen.getByText('entry')).toBeInTheDocument()
    expect(screen.getByText('note to complete')).toBeInTheDocument()
  })
})
