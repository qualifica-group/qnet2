import { useState } from 'react'
import { zodResolver } from '@hookform/resolvers/zod'
import { useTranslation } from 'react-i18next'
import {
  AlertDialog,
  AlertDialogAction,
  AlertDialogCancel,
  AlertDialogContent,
  AlertDialogDescription,
  AlertDialogFooter,
  AlertDialogHeader,
  AlertDialogTitle,
} from '@/components/ui/alert-dialog'
import { FormField } from '@/components/ui/form'
import { Label } from '@/components/ui/label'
import { RadioGroup, RadioGroupItem } from '@/components/ui/radio-group'
import type { AiService } from '@/features/ai-assistant-settings/contracts'
import { useAiAssistantSettings } from '@/features/ai-assistant-settings/hooks'
import { useDirtySections } from '@/features/ai-assistant-settings/sections/use-dirty-sections'
import { ServiceKeyField } from '@/features/ai-assistant-settings/service-keys/service-key-field'
import { SectionForm } from '@/features/ai-assistant-settings/sections/section-form'
import type { SectionComponent } from '@/features/ai-assistant-settings/sections/section-definition'
import { AI_SERVICES, serviceSchema, toServicePayload, toServiceValues, type ServiceFormValues } from '@/features/ai-assistant-settings/sections/service/service-form'
import { useSectionForm } from '@/features/ai-assistant-settings/sections/use-section-form'

/**
 * Active model service and, on each row, the key of that service (spec 0456, ADR 0029). The choice is saved at once;
 * it asks first when the chain has models (saved, or chosen and not yet saved), because the change deletes them
 * (spec 0458).
 */
export const ServiceSection: SectionComponent<'service'> = ({ data }) => {
  const { t } = useTranslation('aiServiceKeys')
  const { t: tSettings } = useTranslation('aiAssistantSettings')
  const { form, onSubmit, isPending } = useSectionForm<'service', ServiceFormValues>({
    section: 'service',
    resolver: zodResolver(serviceSchema),
    defaultValues: toServiceValues(data),
    toValues: toServiceValues,
    toPayload: toServicePayload,
    autoSave: true,
  })
  const settings = useAiAssistantSettings()
  const chainDirty = useDirtySections().has('chain')
  const hasModels = chainDirty || (settings.data?.sections.chain.positions.length ?? 0) > 0
  const [asking, setAsking] = useState<AiService | null>(null)

  const save = (next: AiService) => {
    form.setValue('service', next)
    void onSubmit()
  }
  const choose = (next: AiService) => {
    if (next === data.service) return
    if (hasModels) setAsking(next)
    else save(next)
  }

  return (
    <SectionForm form={form} onSubmit={onSubmit} isPending={isPending} autoSave title={tSettings('service.title')} description={tSettings('service.description')} contentClassName="flex flex-col gap-4">
      <FormField
        control={form.control}
        name="service"
        render={({ field }) => (
          <RadioGroup value={field.value} onValueChange={(next) => choose(next as AiService)} aria-label={t('service.label')} className="gap-4">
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
      <AlertDialog open={asking !== null} onOpenChange={(open) => (open ? undefined : setAsking(null))}>
        <AlertDialogContent>
          <AlertDialogHeader>
            <AlertDialogTitle>{t('service.changeTitle')}</AlertDialogTitle>
            <AlertDialogDescription>{t('service.changeDescription', { service: t(`service.${data.service}`) })}</AlertDialogDescription>
          </AlertDialogHeader>
          <AlertDialogFooter>
            <AlertDialogCancel>{t('service.changeCancel')}</AlertDialogCancel>
            <AlertDialogAction onClick={() => asking && save(asking)}>{t('service.changeConfirm')}</AlertDialogAction>
          </AlertDialogFooter>
        </AlertDialogContent>
      </AlertDialog>
    </SectionForm>
  )
}
