/**
 * Rows of the day entries table with the expandable notes (spec 0460 D-2): an
 * open note is a full-width row right under its voce, read-only. Pure helpers,
 * kept out of the grid component so the row model is testable on its own.
 */

import type { TimeEntry } from '@/features/time-entries/types'

export type DayEntryRow = { kind: 'entry'; entry: TimeEntry } | { kind: 'note'; entry: TimeEntry }

/** Characters per line of an open note at the usual card width: only an estimate for the row height. */
const NOTE_CHARS_PER_LINE = 140
const NOTE_LINE_HEIGHT = 18
const NOTE_VERTICAL_PADDING = 16
/** Taller notes scroll inside their row instead of pushing the table down. */
const NOTE_MAX_LINES = 8

export function hasNote(entry: TimeEntry): boolean {
  return (entry.notes ?? '').trim() !== ''
}

export function buildDayEntryRows(entries: TimeEntry[], expandedNoteIds: ReadonlySet<number>): DayEntryRow[] {
  return entries.flatMap((entry): DayEntryRow[] =>
    expandedNoteIds.has(entry.id) && hasNote(entry)
      ? [
          { kind: 'entry', entry },
          { kind: 'note', entry },
        ]
      : [{ kind: 'entry', entry }],
  )
}

export function dayEntryRowId(row: DayEntryRow): string {
  return row.kind === 'note' ? `note-${row.entry.id}` : String(row.entry.id)
}

export function noteRowHeight(notes: string, factor: number): number {
  const lines = notes
    .split('\n')
    .reduce((total, line) => total + Math.max(1, Math.ceil(line.length / NOTE_CHARS_PER_LINE)), 0)

  return Math.round((Math.min(lines, NOTE_MAX_LINES) * NOTE_LINE_HEIGHT + NOTE_VERTICAL_PADDING) * factor)
}
