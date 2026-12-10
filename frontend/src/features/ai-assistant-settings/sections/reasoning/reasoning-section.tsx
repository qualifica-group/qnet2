import { zodResolver } from '@hookform/resolvers/zod'
import { useTranslation } from 'react-i18next'
import { useWatch } from 'react-hook-form'
import { Button } from '@/components/ui/button'
import { Skeleton } from '@/components/ui/skeleton'
import { useServiceCatalog } from '@/features/ai-assistant-settings/catalog/catalog-api'
import { useAiAssistantSettings } from '@/features/ai-assistant-settings/hooks'
import { ReasoningLevelSelect } from '@/features/ai-assistant-settings/reasoning-level-select'
import { allowedReasoningLevels } from '@/features/ai-assistant-settings/reasoning-levels'
import {
  reasoningSchema,
  toReasoningPayload,
  toReasoningValues,
  type ReasoningFormValues,
} from '@/features/ai-assistant-settings/sections/reasoning/reasoning-form'
import type { SectionComponent } from '@/features/ai-assistant-settings/sections/section-definition'
import { SectionForm } from '@/features/ai-assistant-settings/sections/section-form'
import { useSectionForm } from '@/features/ai-assistant-settings/sections/use-section-form'

/** The reasoning level of the main model, among the levels its catalog entry allows. */
export const ReasoningSection: SectionComponent<'reasoning'> = ({ data }) => {
  const { t } = useTranslation('aiAssistantSettings')
  const settings = useAiAssistantSettings()
  const catalog = useServiceCatalog(settings.data?.sections.service.service ?? 'openrouter')
  const { form, onSubmit, isPending } = useSectionForm<'reasoning', ReasoningFormValues>({
    section: 'reasoning',
    resolver: zodResolver(reasoningSchema),
    defaultValues: toReasoningValues(data),
    toValues: toReasoningValues,
    toPayload: toReasoningPayload,
  })
  const level = useWatch({ control: form.control, name: 'reasoning_effort' })

  const mainModelId = settings.data?.sections.model.model_id
  const model = catalog.data?.models.find((candidate) => candidate.id === mainModelId) ?? null
  const loading = settings.isLoading || catalog.isLoading
  const failed = settings.isError || catalog.isError
  const retry = () => void Promise.all([settings.isError ? settings.refetch() : null, catalog.isError ? catalog.refetch() : null])

  return (
    <SectionForm
      form={form}
      onSubmit={onSubmit}
      isPending={isPending}
      title={t('reasoning.title')}
      description={t('reasoning.description')}
      contentClassName="flex flex-col gap-3"
    >
      {loading ? (
        <Skeleton aria-busy="true" className="h-10 w-full" />
      ) : failed ? (
        <div className="flex items-center gap-2" role="alert">
          <p className="text-sm text-destructive">{t('reasoning.loadError')}</p>
          <Button type="button" variant="secondary" size="sm" onClick={retry}>
            {t('reasoning.retry')}
          </Button>
        </div>
      ) : model !== null && allowedReasoningLevels(model).length > 0 ? (
        <ReasoningLevelSelect
          model={model}
          value={level}
          onChange={(next) => form.setValue('reasoning_effort', next, { shouldDirty: true })}
        />
      ) : (
        <p className="text-sm text-muted-foreground">{t('reasoning.unsupported')}</p>
      )}
    </SectionForm>
  )
}
