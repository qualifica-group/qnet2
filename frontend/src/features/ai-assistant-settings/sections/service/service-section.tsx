import { zodResolver } from '@hookform/resolvers/zod'
import { useTranslation } from 'react-i18next'
import { FormField } from '@/components/ui/form'
import { Label } from '@/components/ui/label'
import { RadioGroup, RadioGroupItem } from '@/components/ui/radio-group'
import { useAiAssistantSettings } from '@/features/ai-assistant-settings/hooks'
import { ServiceKeyField } from '@/features/ai-assistant-settings/service-keys/service-key-field'
import { SectionForm } from '@/features/ai-assistant-settings/sections/section-form'
import type { SectionComponent } from '@/features/ai-assistant-settings/sections/section-definition'
import { AI_SERVICES, chosenModelIdsOf, serviceSchema, toServicePayload, toServiceValues, type ServiceFormValues } from '@/features/ai-assistant-settings/sections/service/service-form'
import { ServicePrices } from '@/features/ai-assistant-settings/sections/service/service-prices'
import { useSectionForm } from '@/features/ai-assistant-settings/sections/use-section-form'

const NO_MODELS: string[] = []

/** Active model service and, on each row, the key of that service; the prices of the direct services follow (spec 0456, ADR 0029). */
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
  const chosenModelIds = changed ? NO_MODELS : chosenModelIdsOf(sections)

  return (
    <SectionForm form={form} onSubmit={onSubmit} isPending={isPending} title={tSettings('service.title')} description={tSettings('service.description')} contentClassName="flex flex-col gap-4">
      <FormField
        control={form.control}
        name="service"
        render={({ field }) => (
          <RadioGroup value={field.value} onValueChange={field.onChange} aria-label={t('service.label')} className="gap-4">
            {AI_SERVICES.map((name) => (
              <div key={name} className="flex flex-col gap-2 sm:flex-row sm:items-start sm:gap-8">
                <div className="flex items-center gap-2 sm:w-40 sm:shrink-0 sm:pt-2">
                  <RadioGroupItem id={`service-${name}`} value={name} />
                  <Label htmlFor={`service-${name}`}>{t(`service.${name}`)}</Label>
                </div>
                <ServiceKeyField service={name} status={data.credentials[name]} error={name === data.service ? data.key_error : null} />
              </div>
            ))}
          </RadioGroup>
        )}
      />
      <p className="text-xs text-muted-foreground">{t('service.changeWarning')}</p>
      {changed ? (
        <p role="status" className="text-sm text-destructive">
          {t('service.changePending')}
        </p>
      ) : null}
      {service === 'openrouter' ? null : (
        <FormField control={form.control} name="prices" render={({ field }) => <ServicePrices service={service} rows={field.value} chosenModelIds={chosenModelIds} onChange={(update) => field.onChange(update(form.getValues('prices')))} />} />
      )}
    </SectionForm>
  )
}
