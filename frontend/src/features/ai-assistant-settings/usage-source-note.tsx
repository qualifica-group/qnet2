import { useTranslation } from 'react-i18next'
import { usageUnavailableKey, type UsageStats } from './usage-stats'

/** Attribution required by the CC BY 4.0 licence of the ranking, or the fixed text when there are no figures. */
export function UsageSourceNote({ stats }: { stats: UsageStats }) {
  const { t, i18n } = useTranslation('aiAssistantUsage')
  const unavailableKey = usageUnavailableKey(stats.unavailable_reason)

  if (unavailableKey !== null) return <p className="text-xs text-muted-foreground">{t(unavailableKey)}</p>
  if (stats.as_of === null) return null

  const date = new Date(stats.as_of).toLocaleDateString(i18n.language, { timeZone: 'UTC' })

  return <p className="text-xs text-muted-foreground">{t('source', { date })}</p>
}
