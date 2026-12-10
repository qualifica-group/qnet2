import { useTranslation } from 'react-i18next'
import { Label } from '@/components/ui/label'
import { RadioGroup, RadioGroupItem } from '@/components/ui/radio-group'
import type { ModelDescriptor } from '@/features/ai-assistant-settings/contracts'
import {
  allowedReasoningLevels,
  defaultReasoningLevel,
  resolveReasoningLevel,
} from '@/features/ai-assistant-settings/reasoning-levels'

interface ReasoningLevelSelectProps {
  /** The chosen main model; null while none is chosen. */
  model: ModelDescriptor | null
  /** Saved level; null means the default of the model. */
  value: string | null
  onChange: (level: string) => void
}

/** Reasoning level of the main model: shown only when the model takes one, with the levels it allows. */
export function ReasoningLevelSelect({ model, value, onChange }: ReasoningLevelSelectProps) {
  const { t } = useTranslation('aiAssistantSettings', { keyPrefix: 'reasoningLevel' })
  const levels = model ? allowedReasoningLevels(model) : []
  if (!model || levels.length === 0) return null

  const selected = resolveReasoningLevel(model, value) ?? undefined
  const modelDefault = defaultReasoningLevel(model)

  return (
    <fieldset className="flex flex-col gap-2">
      <legend className="text-sm font-medium">{t('title')}</legend>
      <p className="text-sm text-muted-foreground">{t('hint')}</p>
      <RadioGroup value={selected} onValueChange={onChange} className="flex flex-wrap gap-4">
        {levels.map((level) => (
          <div key={level} className="flex items-center gap-2">
            <RadioGroupItem id={`reasoning-level-${level}`} value={level} />
            <Label htmlFor={`reasoning-level-${level}`}>
              {t(`levels.${level}`, { defaultValue: level })}
              {level === modelDefault ? ` (${t('default')})` : ''}
            </Label>
          </div>
        ))}
      </RadioGroup>
    </fieldset>
  )
}
