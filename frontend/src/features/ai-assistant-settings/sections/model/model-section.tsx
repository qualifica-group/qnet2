import { zodResolver } from '@hookform/resolvers/zod'
import { useTranslation } from 'react-i18next'
import { useWatch } from 'react-hook-form'
import { FormField, FormItem, FormMessage } from '@/components/ui/form'
import { ModelPicker } from '@/features/ai-assistant-settings/sections/model/model-picker'
import {
  buildModelSchema,
  toModelPayload,
  toModelValues,
  type ModelFormValues,
} from '@/features/ai-assistant-settings/sections/model/model-form'
import { ProviderTable } from '@/features/ai-assistant-settings/sections/model/provider-table'
import { SectionForm } from '@/features/ai-assistant-settings/sections/section-form'
import type { SectionComponent } from '@/features/ai-assistant-settings/sections/section-definition'
import { useSectionForm } from '@/features/ai-assistant-settings/sections/use-section-form'

/** The main model and the providers of the chosen one. */
export const ModelSection: SectionComponent<'model'> = ({ data }) => {
  const { t } = useTranslation('aiAssistantSettings')
  const { form, onSubmit, isPending } = useSectionForm<'model', ModelFormValues>({
    section: 'model',
    resolver: zodResolver(buildModelSchema(t)),
    defaultValues: toModelValues(data),
    toValues: toModelValues,
    toPayload: toModelPayload,
  })
  const modelId = useWatch({ control: form.control, name: 'model_id' })

  return (
    <SectionForm
      form={form}
      onSubmit={onSubmit}
      isPending={isPending}
      title={t('model.title')}
      description={t('model.description')}
      contentClassName="flex flex-col gap-3"
    >
      <FormField
        control={form.control}
        name="model_id"
        render={({ field }) => (
          <FormItem>
            <ModelPicker value={field.value} onChange={field.onChange} />
            <FormMessage />
          </FormItem>
        )}
      />
      <div className="flex flex-col gap-1">
        <h3 className="text-sm font-semibold">{t('providers.title')}</h3>
        <p className="text-xs text-muted-foreground">{t('providers.description')}</p>
        <ProviderTable modelId={modelId} />
      </div>
    </SectionForm>
  )
}
