import { describe, expect, it } from 'vitest'
import {
  isTimeEntryNoteComplete,
  noteForPayload,
  NOTES_MIN_LENGTH,
  timeEntryRequiresNote,
} from '@/features/time-entries/time-entry-notes'

describe('isTimeEntryNoteComplete (spec 0460 D-5)', () => {
  it('requires 10 characters', () => {
    expect(NOTES_MIN_LENGTH).toBe(10)
  })

  it('counts the characters after trimming', () => {
    expect(isTimeEntryNoteComplete('123456789')).toBe(false)
    expect(isTimeEntryNoteComplete('1234567890')).toBe(true)
    expect(isTimeEntryNoteComplete('   123456789   ')).toBe(false)
    expect(isTimeEntryNoteComplete('  1234567890  ')).toBe(true)
  })

  it('treats null, undefined, empty and blank notes as incomplete', () => {
    expect(isTimeEntryNoteComplete(null)).toBe(false)
    expect(isTimeEntryNoteComplete(undefined)).toBe(false)
    expect(isTimeEntryNoteComplete('')).toBe(false)
    expect(isTimeEntryNoteComplete('          ')).toBe(false)
  })
})

describe('timeEntryRequiresNote (spec 0462 D-13)', () => {
  it('requires the note on a free voce and on one owning its task, not on one registered on a task', () => {
    expect(timeEntryRequiresNote({ task: null, owns_task: false })).toBe(true)
    expect(timeEntryRequiresNote({ task: { id: 1 }, owns_task: true })).toBe(true)
    expect(timeEntryRequiresNote({ task: { id: 1 }, owns_task: false })).toBe(false)
  })
})

describe('noteForPayload', () => {
  it('trims the note and sends null when nothing is left', () => {
    expect(noteForPayload('  Nota  ')).toBe('Nota')
    expect(noteForPayload('   ')).toBeNull()
    expect(noteForPayload(null)).toBeNull()
  })
})
