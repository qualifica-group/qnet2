/**
 * Rows of the period table (user request 2026-12-14, it replaced one card per
 * day): every day opens with a full-width header row (status, figures,
 * workload, day note), then its voci, each optionally followed by its open
 * note (spec 0460 D-2). Pure helpers, kept out of the grid component so the
 * row model is testable on its own.
 */

import type { DaySummary, TimeEntry } from '@/features/time-entries/types'

export interface DayHeaderRow {
  kind: 'day'
  day: DaySummary
  /** Part of the row so a toggle hands AG Grid a new object and the header re-renders its chevron. */
  isCollapsed: boolean
}

export type PeriodRow = DayHeaderRow | { kind: 'entry'; entry: TimeEntry } | { kind: 'note'; entry: TimeEntry }

/** Characters per line of an open note at the usual table width: only an estimate for the row height. */
const NOTE_CHARS_PER_LINE = 140
const NOTE_LINE_HEIGHT = 18
const NOTE_VERTICAL_PADDING = 16
/** Taller notes scroll inside their row instead of pushing the table down. */
const NOTE_MAX_LINES = 8

/** First height of a day header, before the renderer measures its real content. */
const DAY_HEADER_ESTIMATED_HEIGHT = 116

export function hasNote(entry: TimeEntry): boolean {
  return (entry.notes ?? '').trim() !== ''
}

export function buildPeriodRows(
  days: DaySummary[],
  collapsedDates: ReadonlySet<string>,
  expandedNoteIds: ReadonlySet<number>,
): PeriodRow[] {
  return days.flatMap((day): PeriodRow[] => {
    const isCollapsed = collapsedDates.has(day.date)
    const header: PeriodRow = { kind: 'day', day, isCollapsed }
    if (isCollapsed) {
      return [header]
    }

    return [
      header,
      ...day.entries.flatMap((entry): PeriodRow[] =>
        expandedNoteIds.has(entry.id) && hasNote(entry)
          ? [
              { kind: 'entry', entry },
              { kind: 'note', entry },
            ]
          : [{ kind: 'entry', entry }],
      ),
    ]
  })
}

export function periodRowId(row: PeriodRow): string {
  if (row.kind === 'day') {
    return `day-${row.day.date}`
  }

  return row.kind === 'note' ? `note-${row.entry.id}` : String(row.entry.id)
}

/** The voce a row is about: null on a day header, which spans the whole table and has no cells. */
export function rowEntry(row: PeriodRow | undefined): TimeEntry | null {
  return row && row.kind !== 'day' ? row.entry : null
}

export function isFullWidthPeriodRow(row: PeriodRow | undefined): boolean {
  return row?.kind === 'day' || row?.kind === 'note'
}

export function noteRowHeight(notes: string, factor: number): number {
  const lines = notes
    .split('\n')
    .reduce((total, line) => total + Math.max(1, Math.ceil(line.length / NOTE_CHARS_PER_LINE)), 0)

  return Math.round((Math.min(lines, NOTE_MAX_LINES) * NOTE_LINE_HEIGHT + NOTE_VERTICAL_PADDING) * factor)
}

/**
 * Height of a full-width row; undefined lets a voce take the grid's own row
 * height. A day header uses the height its renderer last measured, the
 * estimate only until then.
 */
export function periodRowHeight(
  row: PeriodRow | undefined,
  factor: number,
  measuredDayHeight?: number,
): number | undefined {
  if (row?.kind === 'day') {
    return measuredDayHeight ?? Math.round(DAY_HEADER_ESTIMATED_HEIGHT * factor)
  }

  return row?.kind === 'note' ? noteRowHeight(row.entry.notes ?? '', factor) : undefined
}
