import type { TFunction } from 'i18next'
import { toast } from 'sonner'
import { formatItalianDateTime } from '@/features/ai-assistant-spend-limits/format'
import type { SpendLimitAuthor } from '@/features/ai-assistant-spend-limits/types'

/** Name of the amount field of a function row and column, for assistive technology and for its refusal. */
export const functionAmountLabel = (t: TFunction, name: string, column: 'amountText' | 'memberText') => `${name} — ${t(`functions.columns.${column}`)}`

/** What a save leaves of a draft: nothing when it is what was sent, the text when more was typed meanwhile. */
export const unsent = <T>(current: T | undefined, sent: T | undefined): T | undefined => (current === sent ? undefined : current)

/** Callbacks of a save of the editors: `onSaved` clears the drafts sent, then the outcome is told. `t` is bound to `aiAssistantSpendLimits`. */
export const saveCallbacks = (t: TFunction, onSaved: () => void) => ({
  onSuccess: () => {
    onSaved()
    toast.success(t('saved'))
  },
  onError: () => toast.error(t('saveError')),
})

/** Callbacks of a reset of one row, which never touches the drafts. */
export const resetCallbacks = (t: TFunction) => ({
  onSuccess: () => toast.success(t('reset.done')),
  onError: () => toast.error(t('reset.error')),
})

/** Who reset the row by hand and when: the date stays when the author was deleted; "never" only when nobody did. `keys` is the group of texts. */
export function lastResetText(t: TFunction, resetAt: string | null, resetBy: SpendLimitAuthor | null, keys = 'lastReset'): string {
  if (!resetAt) return t(`${keys}.never`)
  const date = formatItalianDateTime(resetAt)

  return resetBy ? t(`${keys}.by`, { name: resetBy.name, date }) : t(`${keys}.dateOnly`, { date })
}

/** Id of the refusal of the amount of a row, written outside the grid and linked to the field. */
export const amountErrorId = (rowId: number, column: string) => `spend-amount-error-${rowId}-${column}`
