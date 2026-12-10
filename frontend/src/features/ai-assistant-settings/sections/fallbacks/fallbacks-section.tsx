import { useState } from 'react'
import { useForm, useWatch } from 'react-hook-form'
import { useTranslation } from 'react-i18next'
import { toast } from 'sonner'
import { Button } from '@/components/ui/button'
import { useServiceCatalog } from '@/features/ai-assistant-settings/catalog/catalog-api'
import { ServiceCatalogView } from '@/features/ai-assistant-settings/catalog/service-catalog-view'
import type { ModelDescriptor } from '@/features/ai-assistant-settings/contracts'
import { FallbackList } from '@/features/ai-assistant-settings/fallback-list'
import { useAiAssistantSettings, useUpdateAiAssistantSettingsSection } from '@/features/ai-assistant-settings/hooks'
import { reserveErrorsByPosition } from '@/features/ai-assistant-settings/sections/fallbacks/fallbacks-errors'
import { describeReserves } from '@/features/ai-assistant-settings/sections/fallbacks/reserve-descriptors'
import type { SectionComponent } from '@/features/ai-assistant-settings/sections/section-definition'
import { SectionForm } from '@/features/ai-assistant-settings/sections/section-form'
import { useFollowServerValues } from '@/features/ai-assistant-settings/sections/use-section-form'

interface FallbacksFormValues {
  reserves: string[]
}

/**
 * The reserve models: the ordered list, and the catalog view of the active service to pick the next one.
 * The server refuses a wrong list with one message per position, shown next to the reserve it is about.
 */
export const FallbacksSection: SectionComponent<'fallbacks'> = ({ data }) => {
  const { t } = useTranslation('aiAssistantSettings')
  const settings = useAiAssistantSettings()
  const service = settings.data?.sections.service.service ?? 'openrouter'
  const catalog = useServiceCatalog(service)
  const update = useUpdateAiAssistantSettingsSection('fallbacks')
  const form = useForm<FallbacksFormValues>({ defaultValues: { reserves: data.reserves } })
  useFollowServerValues(form, { reserves: data.reserves })
  const reserves = useWatch({ control: form.control, name: 'reserves' })
  const [picked, setPicked] = useState<Record<string, ModelDescriptor>>({})
  const [picking, setPicking] = useState(false)
  const [refusals, setRefusals] = useState<Record<number, string>>({})
  const [pickNotice, setPickNotice] = useState<'main' | 'present' | null>(null)

  const mainModelId = settings.data?.sections.model.model_id ?? null
  const known = { ...Object.fromEntries((catalog.data?.models ?? []).map((model) => [model.id, model])), ...picked }

  const setReserves = (ids: string[]) => {
    form.setValue('reserves', ids, { shouldDirty: true })
    setRefusals({})
  }

  const pick = (model: ModelDescriptor) => {
    const notice = model.id === mainModelId ? 'main' : reserves.includes(model.id) ? 'present' : null
    setPickNotice(notice)
    if (notice !== null) return
    setPicked((current) => ({ ...current, [model.id]: model }))
    setReserves([...reserves, model.id])
    setPicking(false)
  }

  const onSubmit = form.handleSubmit((values) => {
    update.mutate(
      { reserves: values.reserves },
      {
        onSuccess: (saved) => {
          form.reset({ reserves: saved.sections.fallbacks.reserves })
          setRefusals({})
          toast.success(t('saved'))
        },
        onError: (error) => {
          const byPosition = reserveErrorsByPosition(error)
          setRefusals(byPosition)
          if (Object.keys(byPosition).length === 0) toast.error(t('saveError'))
        },
      },
    )
  })

  return (
    <SectionForm
        form={form}
        onSubmit={onSubmit}
        isPending={update.isPending}
        title={t('fallbacks.title')}
        description={t('fallbacks.description')}
        contentClassName="flex flex-col gap-3"
      >
        <FallbackList
          reserves={describeReserves(reserves, known)}
          errors={refusals}
          disabled={update.isPending}
          onChange={setReserves}
          onAdd={() => {
            setPicking(true)
            setPickNotice(null)
          }}
        />
        {picking ? (
          <div className="flex flex-col gap-2 rounded-lg border bg-card p-2">
            <div className="flex items-center justify-between gap-2">
              <h4 className="text-sm font-semibold">{t('fallbacks.pickTitle')}</h4>
              <Button type="button" variant="secondary" size="sm" onClick={() => {
                  setPicking(false)
                  setPickNotice(null)
                }}>
                {t('fallbacks.pickClose')}
              </Button>
            </div>
            <ServiceCatalogView
              service={service}
              selectedModelId={mainModelId}
              onSelectModel={pick}
            />
            {pickNotice ? (
              <p role="alert" className="text-sm text-destructive">
                {t(`fallbacks.pickRefused.${pickNotice}`)}
              </p>
            ) : null}
          </div>
        ) : null}
    </SectionForm>
  )
}
