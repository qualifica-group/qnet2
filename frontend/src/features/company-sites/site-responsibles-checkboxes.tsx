import { useTranslation } from 'react-i18next'
import { Checkbox } from '@/components/ui/checkbox'
import { RESPONSIBLE_ID_KEYS, type ResponsibleIdKey } from '@/features/company-sites/types'

interface SiteResponsiblesCheckboxesProps {
  value: readonly ResponsibleIdKey[]
  onChange: (next: ResponsibleIdKey[]) => void
}

/**
 * Picks which of the site's six responsibles receive a notification (spec 0463,
 * `site_responsibles`). Shared by the status email and the table row event.
 */
export function SiteResponsiblesCheckboxes({ value, onChange }: SiteResponsiblesCheckboxesProps) {
  const { t } = useTranslation()

  const toggle = (key: ResponsibleIdKey, checked: boolean) => {
    onChange(RESPONSIBLE_ID_KEYS.filter((candidate) => (candidate === key ? checked : value.includes(candidate))))
  }

  return (
    <div role="group" aria-label={t('companySites.siteResponsibles.label')} className="grid grid-cols-1 gap-1 sm:grid-cols-2">
      {RESPONSIBLE_ID_KEYS.map((key) => (
        <label key={key} className="flex items-center gap-2 text-xs">
          <Checkbox checked={value.includes(key)} onCheckedChange={(checked) => toggle(key, checked === true)} />
          {t(`companySites.form.responsibles.${key.slice(0, -3)}`)}
        </label>
      ))}
    </div>
  )
}
