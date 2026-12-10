import { useId } from 'react'
import { useTranslation } from 'react-i18next'
import { Button } from '@/components/ui/button'
import { Input } from '@/components/ui/input'
import { Label } from '@/components/ui/label'
import type { ModelPrices } from '@/features/ai-assistant-settings/contracts'
import { initialPriceDraft, isPriceDraftComplete, isPriceFieldInvalid, type PriceDraft } from '@/features/ai-assistant-settings/service-keys/price-draft'

const FIELDS = [
  { name: 'input', label: 'prices.input' },
  { name: 'output', label: 'prices.output' },
  { name: 'cache_read', label: 'prices.cacheRead' },
  { name: 'cache_write', label: 'prices.cacheWrite' },
] as const

interface PriceEditorProps {
  modelId: string
  draft: PriceDraft
  /** Public OpenRouter prices for the same id, or null when the catalog does not list it. */
  suggested: ModelPrices | null
  onChange: (draft: PriceDraft) => void
}

/** Prices of one model of a direct service, dollars per million tokens; input and output are mandatory before saving. */
export function PriceEditor({ modelId, draft, suggested, onChange }: PriceEditorProps) {
  const { t } = useTranslation('aiServiceKeys')
  const baseId = useId()
  const incomplete = !isPriceDraftComplete(draft)
  const errorId = `${baseId}-error`

  return (
    <fieldset className="flex flex-col gap-2 rounded-md border border-border bg-card p-3">
      <legend className="px-1 text-sm font-medium">{t('prices.title', { model: modelId })}</legend>
      <p className="text-xs text-muted-foreground">{t('prices.hint')}</p>
      <div className="grid gap-2 sm:grid-cols-2">
        {FIELDS.map(({ name, label }) => (
          <div key={name} className="flex flex-col gap-1">
            <Label htmlFor={`${baseId}-${name}`}>{t(label)}</Label>
            <Input
              id={`${baseId}-${name}`}
              type="text"
              inputMode="decimal"
              autoComplete="off"
              aria-invalid={isPriceFieldInvalid(draft, name)}
              aria-describedby={isPriceFieldInvalid(draft, name) ? errorId : undefined}
              value={draft[name]}
              onChange={(event) => onChange({ ...draft, [name]: event.target.value })}
            />
          </div>
        ))}
      </div>
      {suggested ? (
        <div className="flex flex-wrap items-center gap-2">
          <span className="text-xs text-muted-foreground">{t('prices.suggested')}</span>
          <Button type="button" variant="secondary" size="sm" onClick={() => onChange(initialPriceDraft(null, suggested))}>
            {t('prices.useSuggested')}
          </Button>
        </div>
      ) : (
        <p className="text-xs text-muted-foreground">{t('prices.notSuggested')}</p>
      )}
      {incomplete ? (
        <span id={errorId} role="alert" className="text-xs text-destructive">
          {t('prices.required')}
        </span>
      ) : null}
    </fieldset>
  )
}
