import type { TFunction } from 'i18next'
import { z } from 'zod'
import { RICH_TEXT_NOTE_TEXT_MAX } from '@/components/rich-text/rich-text-constants'
import { getVisibleTextLength } from '@/features/notes/note-rich-text'

/** Below this many characters left the hint gives way to a countdown. */
export const CHARACTER_COUNTER_THRESHOLD = 500

export function buildNoteComposerSchema(t: TFunction) {
  return z.object({
    body: z
      .string()
      .nullable()
      .superRefine((value, ctx) => {
        if (!value) {
          ctx.addIssue({
            code: z.ZodIssueCode.custom,
            message: t('notes.composer.bodyRequired', { defaultValue: 'Scrivi qualcosa prima di inviare.' }),
          })
          return
        }
        if (getVisibleTextLength(value) > RICH_TEXT_NOTE_TEXT_MAX) {
          ctx.addIssue({
            code: z.ZodIssueCode.custom,
            message: t('notes.composer.bodyTooLong', {
              defaultValue: `La nota puo' contenere al massimo ${RICH_TEXT_NOTE_TEXT_MAX} caratteri.`,
              count: RICH_TEXT_NOTE_TEXT_MAX,
            }),
          })
        }
      }),
  })
}

export type NoteComposerFormValues = z.infer<ReturnType<typeof buildNoteComposerSchema>>
