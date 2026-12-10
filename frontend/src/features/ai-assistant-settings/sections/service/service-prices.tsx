import { useState } from 'react'
import { useTranslation } from 'react-i18next'
import { Button } from '@/components/ui/button'
import { Input } from '@/components/ui/input'
import { Label } from '@/components/ui/label'
import { initialPriceDraft, type PriceDraft } from '@/features/ai-assistant-settings/service-keys/price-draft'
import { PriceEditor } from '@/features/ai-assistant-settings/service-keys/price-editor'
import { fetchSuggestedPrices, useSuggestedPrices } from '@/features/ai-assistant-settings/service-keys/suggested-prices'
import { newPriceRow, type PriceRow } from '@/features/ai-assistant-settings/sections/service/service-form'

interface ServicePricesProps {
  service: PriceRow['service']
  rows: PriceRow[]
  onChange: (rows: PriceRow[]) => void
}

function PriceRowEditor({ row, onDraftChange, onRemove }: { row: PriceRow; onDraftChange: (draft: PriceDraft) => void; onRemove: () => void }) {
  const { t } = useTranslation('aiServiceKeys')
  const suggested = useSuggestedPrices(row.service, row.model_id)

  return (
    <div className="flex flex-col gap-1">
      <PriceEditor modelId={row.model_id} draft={row.draft} suggested={suggested.data ?? null} onChange={onDraftChange} />
      <Button type="button" variant="secondary" size="sm" className="self-end" onClick={onRemove}>
        {t('prices.removeModel')}
      </Button>
    </div>
  )
}

/**
 * Prices per model of the active direct service. The model list of Anthropic and OpenAI arrives with the
 * tickets 15 and 16, whose views use the same editor; until then the admin adds a model by its id and the
 * price is prefilled from the public OpenRouter catalog when it lists the id.
 */
export function ServicePrices({ service, rows, onChange }: ServicePricesProps) {
  const { t } = useTranslation('aiServiceKeys')
  const [modelId, setModelId] = useState('')
  const own = rows.filter((row) => row.service === service)

  const addModel = async () => {
    const id = modelId.trim()
    if (id === '' || own.some((row) => row.model_id === id)) {
      return
    }
    const suggested = await fetchSuggestedPrices(service, id).catch(() => null)
    onChange([...rows, newPriceRow(service, id, initialPriceDraft(null, suggested))])
    setModelId('')
  }

  const replace = (target: PriceRow, next: PriceRow | null) =>
    onChange(rows.flatMap((row) => (row !== target ? [row] : next ? [next] : [])))

  return (
    <div className="flex flex-col gap-2">
      <span className="text-sm font-medium">{t('prices.section')}</span>
      {own.map((row) => (
        <PriceRowEditor
          key={row.model_id}
          row={row}
          onDraftChange={(draft) => replace(row, { ...row, draft })}
          onRemove={() => replace(row, null)}
        />
      ))}
      <div className="flex items-end gap-2">
        <div className="flex flex-1 flex-col gap-1">
          <Label htmlFor={`add-model-${service}`}>{t('prices.modelId')}</Label>
          <Input id={`add-model-${service}`} value={modelId} autoComplete="off" onChange={(event) => setModelId(event.target.value)} />
        </div>
        <Button type="button" variant="secondary" onClick={() => void addModel()}>
          {t('prices.addModel')}
        </Button>
      </div>
    </div>
  )
}
