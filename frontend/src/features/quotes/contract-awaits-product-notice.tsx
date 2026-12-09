import { PackagePlus } from 'lucide-react'
import { useTranslation } from 'react-i18next'

/** Spec 0442 D-4: a won offer without products, whose contract waits for the first one. */
export function ContractAwaitsProductNotice() {
  const { t } = useTranslation()

  return (
    <p
      role="status"
      className="flex items-center gap-2 rounded-lg border border-border bg-card px-3 py-2 text-xs text-muted-foreground"
    >
      <PackagePlus aria-hidden="true" className="size-3.5 shrink-0" />
      <span>{t('common.contractedQuote.awaitsProductNotice')}</span>
    </p>
  )
}
