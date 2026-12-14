/**
 * The note of a voce (spec 0460, D-5): required, at least NOTES_MIN_LENGTH
 * characters once trimmed — the client mirror of the backend `TimeEntryNote`
 * rule, shared by every form that writes a voce (segnatempo, task tab, task
 * completion).
 */

import type { z } from 'zod'
import type { TFunction } from 'i18next'

export const NOTES_MIN_LENGTH = 10
/** `notes` column limit (data_contract). */
export const NOTES_MAX_LENGTH = 5000

export function isTimeEntryNoteComplete(notes: string | null | undefined): boolean {
  return (notes ?? '').trim().length >= NOTES_MIN_LENGTH
}

export function addNotesIssue(notes: string | null, ctx: z.RefinementCtx, t: TFunction): void {
  if (!isTimeEntryNoteComplete(notes)) {
    ctx.addIssue({
      code: 'custom',
      path: ['notes'],
      message: t('timeEntries.form.notesTooShort', { count: NOTES_MIN_LENGTH }),
    })
  }
}
