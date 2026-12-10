import { zodResolver } from '@hookform/resolvers/zod'
import { useTranslation } from 'react-i18next'
import { FormField, FormItem, FormMessage } from '@/components/ui/form'
import { ServiceCatalogView } from '@/features/ai-assistant-settings/catalog/service-catalog-view'
import {
  buildModelSchema,
  toModelPayload,
  toModelValues,
  type ModelFormValues,
} from '@/features/ai-assistant-settings/sections/model/model-form'
import { SectionForm } from '@/features/ai-assistant-settings/sections/section-form'
import type { SectionComponent } from '@/features/ai-assistant-settings/sections/section-definition'
import { useSectionForm } from '@/features/ai-assistant-settings/sections/use-section-form'

/** The main model, chosen from the catalog of the active service. */
export const ModelSection: SectionComponent<'model'> = ({ data }) => {
  const { t } = useTranslation('aiAssistantSettings')
  const { form, onSubmit, isPending } = useSectionForm<'model', ModelFormValues>({
    section: 'model',
    resolver: zodResolver(buildModelSchema(t)),
    defaultValues: toModelValues(data),
    toValues: toModelValues,
    toPayload: toModelPayload,
  })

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
            <ServiceCatalogView
              service={data.service}
              selectedModelId={field.value || null}
              onSelectModel={(model) => field.onChange(model.id)}
            />
            <FormMessage />
          </FormItem>
        )}
      />
    </SectionForm>
  )
}
