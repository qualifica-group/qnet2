import { useTranslation } from 'react-i18next'
import { SegmentedControl } from '@/components/ui/segmented-control'
import type { AiService } from '@/features/ai-assistant-settings/contracts'

const SERVICES: readonly AiService[] = ['openrouter', 'anthropic', 'openai']

interface ServiceSelectorProps {
  value: AiService
  onChange: (service: AiService) => void
  disabled?: boolean
}

/** One service at a time (spec 0456, ADR 0029); the page asks for confirmation because the change clears the model choice. */
export function ServiceSelector({ value, onChange, disabled }: ServiceSelectorProps) {
  const { t } = useTranslation('aiServiceKeys')

  return (
    <div className="flex flex-col gap-1.5">
      <span className="text-sm font-medium">{t('service.label')}</span>
      <SegmentedControl
        aria-label={t('service.label')}
        value={value}
        disabled={disabled}
        options={SERVICES.map((service) => ({ value: service, label: t(`service.${service}`) }))}
        onValueChange={onChange}
      />
      <p className="text-xs text-muted-foreground">{t('service.changeWarning')}</p>
    </div>
  )
}
