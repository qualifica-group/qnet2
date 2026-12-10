import { useState } from 'react'
import { ChevronDown, ChevronUp } from 'lucide-react'
import { useTranslation } from 'react-i18next'
import { Button } from '@/components/ui/button'
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select'
import type { ChainRouting } from '@/features/ai-assistant-settings/chain/chain-types'
import type { ModelDescriptor } from '@/features/ai-assistant-settings/contracts'
import { useProviderCatalog } from '@/features/ai-assistant-settings/hooks'
import { ProviderGrid } from '@/features/ai-assistant-settings/provider-grid'
import {
  allowedReasoningLevels,
  defaultReasoningLevel,
  resolveReasoningLevel,
} from '@/features/ai-assistant-settings/reasoning-levels'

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
  const { t } = useTranslation('aiAssistantSettings', { keyPrefix: 'chain.panel' })
  const { t: tLevel } = useTranslation('aiAssistantSettings', { keyPrefix: 'reasoningLevel.levels' })
  const levels = allowedReasoningLevels(model)
  if (levels.length === 0) return null

  const modelDefault = defaultReasoningLevel(model)
  return (
    <Select value={resolveReasoningLevel(model, value) ?? undefined} onValueChange={onChange} disabled={disabled}>
      <SelectTrigger size="sm" className="w-auto min-w-36" aria-label={t('level', { name })}>
        <SelectValue placeholder={t('levelPlaceholder')} />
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
  /** Saved level of the position: the providers listed must carry the reasoning when there is one. */
  level: string | null
  /** Tag of the preferred provider; null is the fastest at the moment. */
  value: string | null
  routing: ChainRouting
  disabled: boolean
  onChange: (tag: string | null) => void
}

/** Provider of one position (OpenRouter only): the button names the choice, the grid under the row changes it. */
export function ChainProviderControl({ modelId, name, level, value, routing, disabled, onChange }: ProviderProps) {
  const { t } = useTranslation('aiAssistantSettings', { keyPrefix: 'chain.panel' })
  const [open, setOpen] = useState(false)
  const catalog = useProviderCatalog(modelId, routing.zdr, routing.dataCollection, routing.requireParameters, level, open || value !== null)
  const label = value === null ? t('providerFastest') : (catalog.data?.items.find((provider) => provider.tag === value)?.name ?? value)

  return (
    <>
      <Button
        type="button"
        variant="secondary"
        size="sm"
        disabled={disabled}
        aria-expanded={open}
        aria-label={t('provider', { name })}
        onClick={() => setOpen((current) => !current)}
      >
        {label}
        {open ? <ChevronUp /> : <ChevronDown />}
      </Button>
      {open ? (
        <div className="basis-full">
          {catalog.data ? (
            <ProviderGrid providers={catalog.data.items} speed={catalog.data.speed} preferred={value} onChange={onChange} disabled={disabled} />
          ) : (
            <p role="status" className="text-xs text-muted-foreground">
              {catalog.isError ? t('providerLoadError') : t('providerLoading')}
            </p>
          )}
        </div>
      ) : null}
    </>
  )
}
