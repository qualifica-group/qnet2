import { zodResolver } from '@hookform/resolvers/zod'
import { useTranslation } from 'react-i18next'
import { FormField } from '@/components/ui/form'
import { useAiAssistantSettings } from '@/features/ai-assistant-settings/hooks'
import { ServiceKeyField } from '@/features/ai-assistant-settings/service-keys/service-key-field'
import { ServiceSelector } from '@/features/ai-assistant-settings/service-keys/service-selector'
import { SectionForm } from '@/features/ai-assistant-settings/sections/section-form'
import type { SectionComponent } from '@/features/ai-assistant-settings/sections/section-definition'
import { AI_SERVICES, serviceSchema, toServicePayload, toServiceValues, type ServiceFormValues } from '@/features/ai-assistant-settings/sections/service/service-form'
import { ServicePrices } from '@/features/ai-assistant-settings/sections/service/service-prices'
import { useSectionForm } from '@/features/ai-assistant-settings/sections/use-section-form'

const NO_MODELS: string[] = []

/** Active model service, the write-only key of each one and the prices of the direct services (spec 0456, ADR 0029). */
export const ServiceSection: SectionComponent<'service'> = ({ data }) => {
  const { t } = useTranslation('aiServiceKeys')
  const { t: tSettings } = useTranslation('aiAssistantSettings')
  const { form, onSubmit, isPending } = useSectionForm<'service', ServiceFormValues>({
    section: 'service',
    resolver: zodResolver(serviceSchema),
    defaultValues: toServiceValues(data),
    toValues: toServiceValues,
    toPayload: toServicePayload,
  })
  const service = form.watch('service')
  const changed = service !== data.service
  const sections = useAiAssistantSettings().data?.sections
  // The chosen models belong to the saved service: while the service is being changed they are not offered
  const chosenModelIds = changed || !sections ? NO_MODELS : [sections.model?.model_id, ...(sections.fallbacks?.reserves ?? [])].filter((id): id is string => Boolean(id))

  return (
    <SectionForm form={form} onSubmit={onSubmit} isPending={isPending} title={tSettings('service.title')} description={tSettings('service.description')} contentClassName="flex flex-col gap-4">
      <FormField control={form.control} name="service" render={({ field }) => <ServiceSelector value={field.value} onChange={field.onChange} disabled={isPending} />} />
      {changed ? (
        <p role="status" className="text-sm text-destructive">
          {t('service.changePending')}
        </p>
      ) : null}
      <div className="grid gap-3 sm:grid-cols-3">
        {AI_SERVICES.map((name) => (
          <FormField
            key={name}
            control={form.control}
            name="api_keys"
            render={({ field }) => (
              <ServiceKeyField
                service={name}
                status={data.credentials[name]}
                value={field.value[name]}
                markedForRemoval={form.watch(`remove.${name}`)}
                error={name === data.service ? data.key_error : null}
                onValueChange={(value) => field.onChange({ ...field.value, [name]: value })}
                onToggleRemoval={() => form.setValue(`remove.${name}`, !form.getValues(`remove.${name}`), { shouldDirty: true })}
              />
            )}
          />
        ))}
      </div>
      {service === 'openrouter' ? null : (
        <FormField control={form.control} name="prices" render={({ field }) => <ServicePrices service={service} rows={field.value} chosenModelIds={chosenModelIds} onChange={field.onChange} />} />
      )}
    </SectionForm>
  )
}
