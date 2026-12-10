import type { TFunction } from 'i18next'
import { useTranslation } from 'react-i18next'
import { formatItalianDateTime } from '@/features/ai-assistant-spend-limits/format'
import type { SpendLimitAuthor } from '@/features/ai-assistant-spend-limits/types'

/** When the spending restarts from zero by itself, in Italian time. */
export function SpendNextReset({ nextResetAt }: { nextResetAt: string }) {
  const { t } = useTranslation('aiAssistantSpendLimits')

  return <p className="text-xs text-muted-foreground">{t('nextReset', { date: formatItalianDateTime(nextResetAt) })}</p>
}

/** Who reset the row by hand and when: the date stays when the author was deleted; "never" only when nobody did. `keys` is the group of texts. */
export function lastResetText(t: TFunction, resetAt: string | null, resetBy: SpendLimitAuthor | null, keys = 'lastReset'): string {
  if (!resetAt) return t(`${keys}.never`)
  const date = formatItalianDateTime(resetAt)

  return resetBy ? t(`${keys}.by`, { name: resetBy.name, date }) : t(`${keys}.dateOnly`, { date })
}

/** The last reset by hand, as a line of text. */
export function SpendLastReset({ resetAt, resetBy }: { resetAt: string | null; resetBy: SpendLimitAuthor | null }) {
  const { t } = useTranslation('aiAssistantSpendLimits')

  return <p className="text-xs text-muted-foreground">{lastResetText(t, resetAt, resetBy)}</p>
}
