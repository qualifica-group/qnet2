import { useTranslation } from 'react-i18next'

/** "Functions" tab: waiting state until ticket 05 builds it. */
export function FunctionsTab() {
  const { t } = useTranslation('aiAssistantSpendLimits')

  return <p className="rounded-xl border border-border bg-card px-3 py-4 text-xs text-muted-foreground">{t('functions.pending')}</p>
}
