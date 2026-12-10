import { zodResolver } from '@hookform/resolvers/zod'
import { useTranslation } from 'react-i18next'
import { FormControl, FormDescription, FormField, FormItem, FormLabel } from '@/components/ui/form'
import { Switch } from '@/components/ui/switch'
import {
  buildGeneralSchema,
  toGeneralPayload,
  toGeneralValues,
  type GeneralFormValues,
} from '@/features/ai-assistant-settings/sections/general/general-form'
import { SectionForm } from '@/features/ai-assistant-settings/sections/section-form'
import type { SectionComponent } from '@/features/ai-assistant-settings/sections/section-definition'
import { useSectionForm } from '@/features/ai-assistant-settings/sections/use-section-form'

/** The general switch of the assistant. */
export const GeneralSection: SectionComponent<'general'> = ({ data }) => {
  const { t } = useTranslation('aiAssistantSettings')
  const { form, onSubmit, isPending } = useSectionForm<'general', GeneralFormValues>({
    section: 'general',
    resolver: zodResolver(buildGeneralSchema()),
    defaultValues: toGeneralValues(data),
    toValues: toGeneralValues,
    toPayload: toGeneralPayload,
  })

  return (
    <SectionForm form={form} onSubmit={onSubmit} isPending={isPending} title={t('general.title')} contentClassName="flex flex-col gap-3">
      <FormField
        control={form.control}
        name="enabled"
        render={({ field }) => (
          <FormItem className="flex items-start justify-between gap-3">
            <div className="flex flex-col gap-0.5">
              <FormLabel>{t('general.enabled')}</FormLabel>
              <FormDescription>{t('general.enabledHint')}</FormDescription>
            </div>
            <FormControl>
              <Switch checked={field.value} onCheckedChange={field.onChange} />
            </FormControl>
          </FormItem>
        )}
      />
    </SectionForm>
  )
}
