import { useState } from 'react'
import { useTranslation } from 'react-i18next'
import { Button } from '@/components/ui/button'
import { Input } from '@/components/ui/input'
import { Label } from '@/components/ui/label'
import { initialPriceDraft, type PriceDraft } from '@/features/ai-assistant-settings/service-keys/price-draft'
import { PriceEditor } from '@/features/ai-assistant-settings/service-keys/price-editor'
import { fetchSuggestedPrices, useSuggestedPrices } from '@/features/ai-assistant-settings/service-keys/suggested-prices'
import { MODEL_ID_MAX, newPriceRow, type PriceRow } from '@/features/ai-assistant-settings/sections/service/service-form'

interface ServicePricesProps {
  service: PriceRow['service']
  rows: PriceRow[]
  /** The main model and the reserves already chosen: each one without a price is offered with the suggested one. */
  chosenModelIds: string[]
  /** Takes the change as a function of the rows at the moment it applies: it may run after an await. */
  onChange: (update: (rows: PriceRow[]) => PriceRow[]) => void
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
 * Prices per model of the active direct service. The models chosen on the page (main and reserves) are offered
 * one click away, any other model is added by its id; in both cases the price is prefilled from the public
 * OpenRouter catalog when it lists the id.
 */
export function ServicePrices({ service, rows, chosenModelIds, onChange }: ServicePricesProps) {
  const { t } = useTranslation('aiServiceKeys')
  const [modelId, setModelId] = useState('')
  const [adding, setAdding] = useState(false)
  const own = rows.filter((row) => row.service === service)

  const unpriced = chosenModelIds.filter((id) => !own.some((row) => row.model_id === id))

  const addModel = async (id: string) => {
    if (id === '' || adding || own.some((row) => row.model_id === id)) {
      return
    }
    setAdding(true)
    const suggested = await fetchSuggestedPrices(service, id).catch(() => null)
    // The duplicate check runs on the rows as they are after the wait: the person may have edited meanwhile
    onChange((current) =>
      current.some((row) => row.service === service && row.model_id === id) ? current : [...current, newPriceRow(service, id, initialPriceDraft(null, suggested), suggested?.reasoning ?? null)],
    )
    setAdding(false)
  }

  const replace = (target: PriceRow, next: PriceRow | null) =>
    onChange((current) => current.flatMap((row) => (row.service !== target.service || row.model_id !== target.model_id ? [row] : next ? [next] : [])))

  return (
    <div className="flex flex-col gap-2">
      <span className="text-sm font-medium">{t('prices.section')}</span>
      {unpriced.map((id) => (
        <Button key={id} type="button" variant="secondary" size="sm" className="self-start" disabled={adding} onClick={() => void addModel(id)}>
          {t('prices.addChosen', { model: id })}
        </Button>
      ))}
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
          <Input id={`add-model-${service}`} value={modelId} maxLength={MODEL_ID_MAX} autoComplete="off" onChange={(event) => setModelId(event.target.value)} />
        </div>
        <Button type="button" variant="secondary" disabled={adding} onClick={() => {
            const id = modelId.trim()
            // The field is emptied only if it still holds the id just added: the person may have typed another meanwhile
            void addModel(id).then(() => setModelId((current) => (current.trim() === id ? '' : current)))
          }}>
          {t('prices.addModel')}
        </Button>
      </div>
    </div>
  )
}
