import { useState } from 'react'
import { useForm, useWatch } from 'react-hook-form'
import { useTranslation } from 'react-i18next'
import { toast } from 'sonner'
import { Button } from '@/components/ui/button'
import { useServiceCatalog } from '@/features/ai-assistant-settings/catalog/catalog-api'
import { ServiceCatalogView } from '@/features/ai-assistant-settings/catalog/service-catalog-view'
import { chainErrors } from '@/features/ai-assistant-settings/chain/chain-errors'
import { ChainModelsPanel } from '@/features/ai-assistant-settings/chain/chain-models-panel'
import { chainModelsNamespace } from '@/features/ai-assistant-settings/chain/chain-models-texts'
import { addPosition } from '@/features/ai-assistant-settings/chain/chain-positions'
import { MAX_CHAIN_POSITIONS, type ChainErrors, type ChainPosition } from '@/features/ai-assistant-settings/chain/chain-types'
import type { ModelDescriptor } from '@/features/ai-assistant-settings/contracts'
import { useAiAssistantSettings, useUpdateAiAssistantSettingsSection } from '@/features/ai-assistant-settings/hooks'
import type { SectionComponent } from '@/features/ai-assistant-settings/sections/section-definition'
import { SectionForm } from '@/features/ai-assistant-settings/sections/section-form'
import { useFollowServerValues } from '@/features/ai-assistant-settings/sections/use-section-form'

interface ChainFormValues {
  positions: ChainPosition[]
}

/**
 * The chain of models: the main model and its reserves in one ordered list, each position with its own level and
 * provider, and the families → models view of the active service to add the next one. The server refuses a wrong
 * chain with one message per position, shown next to the position it is about.
 */
export const ChainSection: SectionComponent<'chain'> = ({ data }) => {
  const { t } = useTranslation('aiAssistantSettings')
  const { t: tChain } = useTranslation(chainModelsNamespace)
  const settings = useAiAssistantSettings()
  const service = settings.data?.sections.service.service ?? 'openrouter'
  const routing = settings.data?.sections.routing
  const catalog = useServiceCatalog(service)
  const update = useUpdateAiAssistantSettingsSection('chain')
  const form = useForm<ChainFormValues>({ defaultValues: { positions: data.positions } })
  useFollowServerValues(form, { positions: data.positions })
  const positions = useWatch({ control: form.control, name: 'positions' })
  const [picked, setPicked] = useState<Record<string, ModelDescriptor>>({})
  const [picking, setPicking] = useState(false)
  const [pickNotice, setPickNotice] = useState<string | null>(null)
  const [refusals, setRefusals] = useState<{ byPosition: ChainErrors; general: string | null }>({ byPosition: {}, general: null })

  const models = { ...Object.fromEntries((catalog.data?.models ?? []).map((model) => [model.id, model])), ...picked }

  const setPositions = (next: ChainPosition[]) => {
    form.setValue('positions', next, { shouldDirty: true })
    setRefusals({ byPosition: {}, general: null })
  }

  const pick = (model: ModelDescriptor) => {
    const added = addPosition(positions, model.id)
    setPickNotice(added.refused === null ? null : tChain(`pickRefused.${added.refused}`, { max: MAX_CHAIN_POSITIONS }))
    if (added.refused !== null) return
    setPicked((current) => ({ ...current, [model.id]: model }))
    setPositions(added.positions)
    setPicking(false)
  }

  const closePicking = () => {
    setPicking(false)
    setPickNotice(null)
  }

  const onSubmit = form.handleSubmit((values) => {
    update.mutate(
      { positions: values.positions },
      {
        onSuccess: (saved) => {
          form.reset({ positions: saved.sections.chain.positions })
          setRefusals({ byPosition: {}, general: null })
          toast.success(t('saved'))
        },
        onError: (error) => {
          const refused = chainErrors(error)
          setRefusals(refused)
          if (Object.keys(refused.byPosition).length === 0 && refused.general === null) toast.error(t('saveError'))
        },
      },
    )
  })

  return (
    <SectionForm
      form={form}
      onSubmit={onSubmit}
      isPending={update.isPending}
      title={t('chain.title')}
      description={t('chain.description')}
      contentClassName="flex flex-col gap-3"
    >
      <ChainModelsPanel
        positions={positions}
        models={models}
        service={service}
        routing={{ zdr: routing?.zdr ?? true, dataCollection: routing?.data_collection ?? 'deny' }}
        errors={refusals.byPosition}
        generalError={refusals.general}
        pickNotice={picking ? pickNotice : null}
        disabled={update.isPending}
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
