/**
 * The note of a voce (spec 0460, D-5): required, at least NOTES_MIN_LENGTH
 * characters once trimmed — the client mirror of the backend `TimeEntryNote`
 * rule. Spec 0462 D-13: only a voce of the segnatempo needs it; one registered
 * from a task (its tab, the completion) does not.
 */

import type { z } from 'zod'
import type { TFunction } from 'i18next'

export const NOTES_MIN_LENGTH = 10
/** `notes` column limit (data_contract). */
export const NOTES_MAX_LENGTH = 5000

export function isTimeEntryNoteComplete(notes: string | null | undefined): boolean {
  return (notes ?? '').trim().length >= NOTES_MIN_LENGTH
}

/** Spec 0462 D-13: a voce on a task it does not own was registered from that task. */
export function timeEntryRequiresNote(entry: { task: unknown; owns_task: boolean }): boolean {
  return entry.task === null || entry.owns_task
}

/** The trimmed note for the wire, `null` when nothing is left. */
export function noteForPayload(notes: string | null): string | null {
  const trimmed = (notes ?? '').trim()
  return trimmed === '' ? null : trimmed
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
