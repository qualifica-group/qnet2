import { useTranslation } from 'react-i18next'
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select'
import { chainModelsNamespace } from '@/features/ai-assistant-settings/chain/chain-models-texts'
import type { ChainRouting } from '@/features/ai-assistant-settings/chain/chain-types'
import type { ModelDescriptor } from '@/features/ai-assistant-settings/contracts'
import { useProviderCatalog } from '@/features/ai-assistant-settings/hooks'
import {
  allowedReasoningLevels,
  defaultReasoningLevel,
  resolveReasoningLevel,
} from '@/features/ai-assistant-settings/reasoning-levels'

/** Radix gives no empty value to an item: this one stands for "the fastest provider". */
const FASTEST = '__fastest__'

interface LevelProps {
  model: ModelDescriptor
  name: string
  /** Saved level; null is the default of the model. */
  value: string | null
  disabled: boolean
  onChange: (level: string) => void
}

/** Reasoning level of one position: shown only when the model takes one, with the levels it allows. */
export function ChainLevelSelect({ model, name, value, disabled, onChange }: LevelProps) {
  const { t } = useTranslation(chainModelsNamespace)
  const { t: tLevel } = useTranslation('aiAssistantSettings', { keyPrefix: 'reasoningLevel.levels' })
  const levels = allowedReasoningLevels(model)
  if (levels.length === 0) return null

  const modelDefault = defaultReasoningLevel(model)
  return (
    <Select value={resolveReasoningLevel(model, value) ?? undefined} onValueChange={onChange} disabled={disabled}>
      <SelectTrigger size="sm" className="w-36" aria-label={t('level', { name })}>
        <SelectValue />
      </SelectTrigger>
      <SelectContent>
        {levels.map((level) => (
          <SelectItem key={level} value={level}>
            {tLevel(level, { defaultValue: level })}
            {level === modelDefault ? ` (${t('levelDefault')})` : ''}
          </SelectItem>
        ))}
      </SelectContent>
    </Select>
  )
}

interface ProviderProps {
  modelId: string
  name: string
  /** Tag of the preferred provider; null is the fastest at the moment. */
  value: string | null
  routing: ChainRouting
  disabled: boolean
  onChange: (tag: string | null) => void
}

/** Provider of one position (OpenRouter only): the fastest, or one of those that serve the model. */
export function ChainProviderSelect({ modelId, name, value, routing, disabled, onChange }: ProviderProps) {
  const { t } = useTranslation(chainModelsNamespace)
  const providers = useProviderCatalog(modelId, routing.zdr, routing.dataCollection, true).data?.items ?? []
  // A saved provider stays selectable while the list is loading or no longer includes it
  const options = value !== null && !providers.some((provider) => provider.tag === value) ? [{ tag: value, name: value }, ...providers] : providers

  return (
    <Select value={value ?? FASTEST} onValueChange={(next) => onChange(next === FASTEST ? null : next)} disabled={disabled}>
      <SelectTrigger size="sm" className="w-44" aria-label={t('provider', { name })}>
        <SelectValue />
      </SelectTrigger>
      <SelectContent>
        <SelectItem value={FASTEST}>{t('providerFastest')}</SelectItem>
        {options.map((provider) => (
          <SelectItem key={provider.tag} value={provider.tag}>
            {provider.name}
          </SelectItem>
        ))}
      </SelectContent>
    </Select>
  )
}
