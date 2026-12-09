import { useTranslation } from 'react-i18next'
import type { FilterViewRecipient, FilterViewVisibility } from '@/features/table/types'

interface SharedWithHintProps {
  view: {
    owned: boolean
    owner_name: string | null
    visibility: FilterViewVisibility
    recipients: FilterViewRecipient[]
  }
}

/**
 * The muted trailing hint of a saved-filter row: "Condivisa da X" on another
 * user's filter, "N persone" (names in the tooltip) on my own filter shared
 * with people (spec 0455). Nothing otherwise.
 */
export function SharedWithHint({ view }: SharedWithHintProps) {
  const { t } = useTranslation()

  if (!view.owned && view.owner_name) {
    return <span className="truncate text-xs text-muted-foreground">{t('table.sharedBy', { name: view.owner_name })}</span>
  }

  if (view.owned && view.visibility === 'users' && view.recipients.length > 0) {
    return (
      <span
        className="truncate text-xs text-muted-foreground"
        title={view.recipients.map((recipient) => recipient.name).join(', ')}
      >
        {t('table.recipients.count', { count: view.recipients.length })}
      </span>
    )
  }

  return null
}
