import { useTranslation } from 'react-i18next'
import { formatDate } from '@/lib/formatting/date-display'
import { usageUnavailableKey, type UsageStats } from './usage-stats'

/** Attribution required by the CC BY 4.0 licence of the ranking, or the fixed text when there are no figures. */
export function UsageSourceNote({ stats }: { stats: Pick<UsageStats, 'as_of' | 'unavailable_reason'> }) {
  const { t } = useTranslation('aiAssistantUsage')
  const unavailableKey = usageUnavailableKey(stats.unavailable_reason)

  if (unavailableKey !== null) return <p className="text-xs text-muted-foreground">{t(unavailableKey)}</p>
  if (stats.as_of === null) return null

  return (
    <div className="space-y-0.5 text-xs text-muted-foreground">
      <p>{t('source', { date: formatDate(stats.as_of) })}</p>
      <p>{t('minimum')}</p>
    </div>
  )
}
