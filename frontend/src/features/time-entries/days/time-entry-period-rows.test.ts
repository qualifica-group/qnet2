import { describe, expect, it } from 'vitest'
import {
  buildPeriodRows,
  hasNote,
  noteRowHeight,
  periodRowHeight,
  periodRowId,
  rowEntry,
  type PeriodRow,
} from '@/features/time-entries/days/time-entry-period-rows'
import type { DaySummary, TimeEntry } from '@/features/time-entries/types'

function entry(id: number, notes: string | null): TimeEntry {
  return { id, notes } as TimeEntry
}

function day(date: string, entries: TimeEntry[]): DaySummary {
  return { date, entries } as DaySummary
}

const NO_DATES: ReadonlySet<string> = new Set()
const NO_NOTES: ReadonlySet<number> = new Set()

// REQUIREMENT CHANGED (user request 2026-12-14): one table for the whole period, every day opens with its
// header row; the expandable notes of spec 0460 D-2 keep their behaviour inside it.
describe('buildPeriodRows (period table)', () => {
  const days = [day('2026-12-14', [entry(1, 'Nota della prima voce'), entry(2, null)]), day('2026-12-13', [entry(3, null)])]

  it('opens every day with its header row, followed by its voci', () => {
    expect(buildPeriodRows(days, NO_DATES, NO_NOTES).map(periodRowId)).toEqual([
      'day-2026-12-14',
      '1',
      '2',
      'day-2026-12-13',
      '3',
    ])
  })

  it('keeps only the header of a collapsed day, marked as collapsed', () => {
    const rows = buildPeriodRows(days, new Set(['2026-12-14']), NO_NOTES)

    expect(rows.map(periodRowId)).toEqual(['day-2026-12-14', 'day-2026-12-13', '3'])
    expect(rows[0]).toMatchObject({ kind: 'day', isCollapsed: true })
    expect(rows[1]).toMatchObject({ kind: 'day', isCollapsed: false })
  })

  it('shows the header of a day without voci', () => {
    expect(buildPeriodRows([day('2026-12-12', [])], NO_DATES, NO_NOTES).map(periodRowId)).toEqual(['day-2026-12-12'])
  })
})

describe('buildPeriodRows expandable notes (spec 0460 D-2)', () => {
  const entries = [entry(1, 'Nota della prima voce'), entry(2, null), entry(3, '   '), entry(4, 'Nota della quarta')]
  const days = [day('2026-12-14', entries)]

  it('adds a note row right under each expanded voce that has a note', () => {
    expect(buildPeriodRows(days, NO_DATES, new Set([1, 4])).map(periodRowId)).toEqual([
      'day-2026-12-14',
      '1',
      'note-1',
      '2',
      '3',
      '4',
      'note-4',
    ])
  })

  it('ignores expanded ids whose voce has no (or a blank) note', () => {
    const kinds = buildPeriodRows(days, NO_DATES, new Set([2, 3, 99])).map((row: PeriodRow) => row.kind)

    expect(kinds).toEqual(['day', 'entry', 'entry', 'entry', 'entry'])
  })

  it('hides the open notes of a collapsed day with its voci', () => {
    expect(buildPeriodRows(days, new Set(['2026-12-14']), new Set([1])).map(periodRowId)).toEqual(['day-2026-12-14'])
  })

  it('tells a note from a blank one', () => {
    expect(hasNote(entry(1, 'x'))).toBe(true)
    expect(hasNote(entry(1, '  '))).toBe(false)
    expect(hasNote(entry(1, null))).toBe(false)
  })
})

describe('rowEntry', () => {
  it('returns the voce of an entry or note row, nothing for a day header', () => {
    const voce = entry(1, 'Nota della voce')

    expect(rowEntry({ kind: 'entry', entry: voce })).toBe(voce)
    expect(rowEntry({ kind: 'note', entry: voce })).toBe(voce)
    expect(rowEntry({ kind: 'day', day: day('2026-12-14', []), isCollapsed: false })).toBeNull()
    expect(rowEntry(undefined)).toBeNull()
  })
})

describe('periodRowHeight', () => {
  const header: PeriodRow = { kind: 'day', day: day('2026-12-14', []), isCollapsed: false }

  it('leaves a voce to the grid row height', () => {
    expect(periodRowHeight({ kind: 'entry', entry: entry(1, null) }, 1)).toBeUndefined()
  })

  it('sizes a note row on its text', () => {
    expect(periodRowHeight({ kind: 'note', entry: entry(1, 'una riga') }, 1)).toBe(noteRowHeight('una riga', 1))
  })

  it('uses the measured height of a day header, the scaled estimate before it is measured', () => {
    expect(periodRowHeight(header, 1, 140)).toBe(140)
    expect(periodRowHeight(header, 2)).toBe((periodRowHeight(header, 1) ?? 0) * 2)
  })
})

describe('noteRowHeight (spec 0460 D-2)', () => {
  it('grows with the lines of the note', () => {
    expect(noteRowHeight('una riga', 1)).toBeLessThan(noteRowHeight('una riga\ndue righe', 1))
  })

  it('caps the height at 8 lines, the longer notes scroll', () => {
    const eight = noteRowHeight(Array.from({ length: 8 }, () => 'riga').join('\n'), 1)
    const twenty = noteRowHeight(Array.from({ length: 20 }, () => 'riga').join('\n'), 1)

    expect(twenty).toBe(eight)
  })

  it('wraps a very long line into several lines', () => {
    expect(noteRowHeight('x'.repeat(400), 1)).toBeGreaterThan(noteRowHeight('x', 1))
  })

  it('scales with the UI factor', () => {
    expect(noteRowHeight('una riga', 2)).toBe(noteRowHeight('una riga', 1) * 2)
  })
})
