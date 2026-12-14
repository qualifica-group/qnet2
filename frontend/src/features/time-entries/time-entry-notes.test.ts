import { describe, expect, it } from 'vitest'
import { isTimeEntryNoteComplete, NOTES_MIN_LENGTH } from '@/features/time-entries/time-entry-notes'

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
