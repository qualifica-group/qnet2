import { describe, expect, it } from 'vitest'
import {
  buildDayEntryRows,
  dayEntryRowId,
  hasNote,
  noteRowHeight,
} from '@/features/time-entries/days/time-entry-note-rows'
import type { TimeEntry } from '@/features/time-entries/types'

function entry(id: number, notes: string | null): TimeEntry {
  return { id, notes } as TimeEntry
}

describe('buildDayEntryRows (spec 0460 D-2)', () => {
  const entries = [entry(1, 'Nota della prima voce'), entry(2, null), entry(3, '   '), entry(4, 'Nota della quarta')]

  it('adds no note row when nothing is expanded', () => {
    expect(buildDayEntryRows(entries, new Set()).map((row) => row.kind)).toEqual(['entry', 'entry', 'entry', 'entry'])
  })

  it('adds a note row right under each expanded voce that has a note', () => {
    const rows = buildDayEntryRows(entries, new Set([1, 4]))

    expect(rows.map(dayEntryRowId)).toEqual(['1', 'note-1', '2', '3', '4', 'note-4'])
  })

  it('ignores expanded ids whose voce has no (or a blank) note', () => {
    const rows = buildDayEntryRows(entries, new Set([2, 3, 99]))

    expect(rows.map((row) => row.kind)).toEqual(['entry', 'entry', 'entry', 'entry'])
  })

  it('tells a note from a blank one', () => {
    expect(hasNote(entry(1, 'x'))).toBe(true)
    expect(hasNote(entry(1, '  '))).toBe(false)
    expect(hasNote(entry(1, null))).toBe(false)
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
