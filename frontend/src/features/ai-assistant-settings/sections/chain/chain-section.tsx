import { useState } from 'react'
import { zodResolver } from '@hookform/resolvers/zod'
import { useWatch } from 'react-hook-form'
import { useTranslation } from 'react-i18next'
import { Button } from '@/components/ui/button'
import { useServiceCatalog } from '@/features/ai-assistant-settings/catalog/catalog-api'
import { ServiceCatalogView } from '@/features/ai-assistant-settings/catalog/service-catalog-view'
import { chainErrors } from '@/features/ai-assistant-settings/chain/chain-errors'
import { ChainModelsPanel } from '@/features/ai-assistant-settings/chain/chain-models-panel'
import { addPosition } from '@/features/ai-assistant-settings/chain/chain-positions'
import { MAX_CHAIN_POSITIONS, type ChainErrors, type ChainPosition } from '@/features/ai-assistant-settings/chain/chain-types'
import type { ModelDescriptor } from '@/features/ai-assistant-settings/contracts'
import { useAiAssistantSettings } from '@/features/ai-assistant-settings/hooks'
import type { SectionComponent } from '@/features/ai-assistant-settings/sections/section-definition'
import { SectionForm } from '@/features/ai-assistant-settings/sections/section-form'
import { chainSchema, toChainPayload, toChainValues, type ChainFormValues } from '@/features/ai-assistant-settings/sections/chain/chain-form'
import { useSectionForm } from '@/features/ai-assistant-settings/sections/use-section-form'

const NO_REFUSALS: { byPosition: ChainErrors; general: string | null } = { byPosition: {}, general: null }

/**
 * The chain of models: the main model and its reserves in one ordered list, each position with its own level and
 * provider, and the families → models view of the active service to add the next one. The server refuses a wrong
 * chain with one message per position, shown next to the position it is about.
 */
export const ChainSection: SectionComponent<'chain', { onDirtyChange: (dirty: boolean) => void }> = ({ data, onDirtyChange }) => {
  const { t } = useTranslation('aiAssistantSettings')
  const settings = useAiAssistantSettings()
  const service = settings.data?.sections.service.service ?? 'openrouter'
  const routing = settings.data?.sections.routing
  const catalog = useServiceCatalog(service)
  const [picked, setPicked] = useState<Record<string, ModelDescriptor>>({})
  const [picking, setPicking] = useState(false)
  const [pickNotice, setPickNotice] = useState<string | null>(null)
  const [refusals, setRefusals] = useState<{ byPosition: ChainErrors; general: string | null }>(NO_REFUSALS)
  const { form, onSubmit, isPending } = useSectionForm<'chain', ChainFormValues>({
    section: 'chain',
    resolver: zodResolver(chainSchema),
    defaultValues: toChainValues(data),
    toValues: toChainValues,
    toPayload: toChainPayload,
    onDirtyChange,
    onSaved: () => setRefusals(NO_REFUSALS),
    onRefused: (error) => {
      const refused = chainErrors(error)
      setRefusals(refused)
      return Object.keys(refused.byPosition).length > 0 || refused.general !== null
    },
  })
  const positions = useWatch({ control: form.control, name: 'positions' })

  // The catalog is the current truth; a model picked earlier only fills in while the catalog does not list it
  const models = { ...picked, ...Object.fromEntries((catalog.data?.models ?? []).map((model) => [model.id, model])) }

  const setPositions = (next: ChainPosition[]) => {
    form.setValue('positions', next, { shouldDirty: true })
    setRefusals(NO_REFUSALS)
  }

  const pick = (model: ModelDescriptor) => {
    const added = addPosition(positions, model.id)
    setPickNotice(added.refused === null ? null : t(`chain.panel.pickRefused.${added.refused}`, { max: MAX_CHAIN_POSITIONS }))
    if (added.refused !== null) return
    setPicked((current) => ({ ...current, [model.id]: model }))
    setPositions(added.positions)
    setPicking(false)
  }

  const closePicking = () => {
    setPicking(false)
    setPickNotice(null)
  }

  return (
    <SectionForm
      form={form}
      onSubmit={onSubmit}
      isPending={isPending}
      title={t('chain.title')}
      description={t('chain.description')}
      contentClassName="flex flex-col gap-3"
    >
      <ChainModelsPanel
        positions={positions}
        models={models}
        service={service}
        routing={{ zdr: routing?.zdr ?? true, dataCollection: routing?.data_collection ?? 'deny', requireParameters: routing?.require_parameters ?? true }}
        errors={refusals.byPosition}
        generalError={refusals.general}
        pickNotice={picking ? pickNotice : null}
        disabled={isPending}
        onChange={setPositions}
        onAdd={() => {
          setPicking(true)
          setPickNotice(null)
        }}
      />
      {picking ? (
        <div className="flex flex-col gap-2 rounded-lg border bg-card p-2">
          <div className="flex items-center justify-between gap-2">
            <h4 className="text-sm font-semibold">{t('chain.pickTitle')}</h4>
            <Button type="button" variant="secondary" size="sm" onClick={closePicking}>
              {t('chain.pickClose')}
            </Button>
          </div>
          <ServiceCatalogView service={service} selectedModelId={positions[0]?.model_id ?? null} onSelectModel={pick} />
        </div>
      ) : null}
    </SectionForm>
  )
}
