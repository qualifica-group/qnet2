import { useTranslation } from 'react-i18next'
import { Label } from '@/components/ui/label'
import { Switch } from '@/components/ui/switch'
import type { SurfaceSwitchValues } from '@/features/ai-assistant-advanced/contracts'

interface SurfaceSwitchesProps {
  values: SurfaceSwitchValues
  onChange: (values: SurfaceSwitchValues) => void
  disabled?: boolean
}

const SURFACES = [
  { key: 'floating_enabled', label: 'surfaces.floating', hint: 'surfaces.floatingHint' },
  { key: 'page_enabled', label: 'surfaces.page', hint: 'surfaces.pageHint' },
] as const

/** The two switches of the assistant surfaces: the floating window and the page. */
export function SurfaceSwitches({ values, onChange, disabled }: SurfaceSwitchesProps) {
  const { t } = useTranslation('aiAssistantAdvanced')

  return (
    <section className="flex flex-col gap-3">
      <div>
        <h3 className="text-base font-medium">{t('surfaces.title')}</h3>
        <p className="text-sm text-muted-foreground">{t('surfaces.description')}</p>
      </div>
      {SURFACES.map(({ key, label, hint }) => (
        <div key={key} className="flex items-start justify-between gap-3">
          <div className="flex flex-col gap-0.5">
            <Label htmlFor={`surface-${key}`}>{t(label)}</Label>
            <p className="text-sm text-muted-foreground">{t(hint)}</p>
          </div>
          <Switch
            id={`surface-${key}`}
            checked={values[key]}
            disabled={disabled}
            onCheckedChange={(checked) => onChange({ ...values, [key]: checked })}
          />
        </div>
      ))}
    </section>
  )
}
