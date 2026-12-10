import { useTranslation } from 'react-i18next'

/** "People" tab: waiting state until ticket 04 builds it. */
export function UsersTab() {
  const { t } = useTranslation('aiAssistantSpendLimits')

  return <p className="rounded-xl border border-border bg-card px-3 py-4 text-xs text-muted-foreground">{t('users.pending')}</p>
}
