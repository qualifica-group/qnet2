import { useTranslation } from 'react-i18next'
import { formatItalianDateTime } from '@/features/ai-assistant-spend-limits/format'
import { lastResetText } from '@/features/ai-assistant-spend-limits/limit-editor-support'
import type { SpendLimitAuthor } from '@/features/ai-assistant-spend-limits/types'

/** When the spending restarts from zero by itself, in Italian time. */
export function SpendNextReset({ nextResetAt }: { nextResetAt: string }) {
  const { t } = useTranslation('aiAssistantSpendLimits')

  return <p className="text-xs text-muted-foreground">{t('nextReset', { date: formatItalianDateTime(nextResetAt) })}</p>
}

/** The last reset by hand, as a line of text. */
export function SpendLastReset({ resetAt, resetBy }: { resetAt: string | null; resetBy: SpendLimitAuthor | null }) {
  const { t } = useTranslation('aiAssistantSpendLimits')

  return <p className="text-xs text-muted-foreground">{lastResetText(t, resetAt, resetBy)}</p>
}
