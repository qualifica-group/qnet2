import { useTranslation } from 'react-i18next'
import { formatItalianDateTime } from '@/features/ai-assistant-spend-limits/format'
import type { SpendLimitAuthor } from '@/features/ai-assistant-spend-limits/types'

/** When the spending restarts from zero by itself, in Italian time. */
export function SpendNextReset({ nextResetAt }: { nextResetAt: string }) {
  const { t } = useTranslation('aiAssistantSpendLimits')

  return <p className="text-xs text-muted-foreground">{t('nextReset', { date: formatItalianDateTime(nextResetAt) })}</p>
}

/** Who reset the row by hand and when; "never" when nobody did. */
export function SpendLastReset({ resetAt, resetBy }: { resetAt: string | null; resetBy: SpendLimitAuthor | null }) {
  const { t } = useTranslation('aiAssistantSpendLimits')

  return (
    <p className="text-xs text-muted-foreground">
      {resetAt && resetBy ? t('lastReset.by', { name: resetBy.name, date: formatItalianDateTime(resetAt) }) : t('lastReset.never')}
    </p>
  )
}
