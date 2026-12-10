import { zodResolver } from '@hookform/resolvers/zod'
import { useTranslation } from 'react-i18next'
import { FormControl, FormDescription, FormField, FormItem, FormLabel, FormMessage } from '@/components/ui/form'
import { Input } from '@/components/ui/input'
import { Switch } from '@/components/ui/switch'
import {
  buildGeneralSchema,
  formatCapText,
  toGeneralPayload,
  toGeneralValues,
  type GeneralFormValues,
} from '@/features/ai-assistant-settings/sections/general/general-form'
import { SectionForm } from '@/features/ai-assistant-settings/sections/section-form'
import type { SectionComponent } from '@/features/ai-assistant-settings/sections/section-definition'
import { useSectionForm } from '@/features/ai-assistant-settings/sections/use-section-form'

const CURRENCY_SYMBOL = '$'
const CAP_FIELDS = ['spend_cap_person_usd', 'spend_cap_total_usd'] as const

/** General switch and monthly spend caps. */
export const GeneralSection: SectionComponent<'general'> = ({ data }) => {
  const { t } = useTranslation('aiAssistantSettings')
  const { form, onSubmit, isPending } = useSectionForm<'general', GeneralFormValues>({
    section: 'general',
    resolver: zodResolver(buildGeneralSchema(t)),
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
      <div className="flex flex-col gap-1">
        <h3 className="text-sm font-semibold">{t('general.caps.title')}</h3>
        <p className="text-xs text-muted-foreground">{t('general.caps.description')}</p>
        <div className="grid gap-3 sm:grid-cols-2">
          {CAP_FIELDS.map((name) => (
            <FormField
              key={name}
              control={form.control}
              name={name}
              render={({ field }) => (
                <FormItem>
                  <FormLabel>{t(name === 'spend_cap_person_usd' ? 'general.caps.person' : 'general.caps.total')}</FormLabel>
                  <div className="relative">
                    <FormControl>
                      <Input
                        {...field}
                        inputMode="decimal"
                        autoComplete="off"
                        className="pr-8"
                        onBlur={() => {
                          field.onChange(formatCapText(field.value))
                          field.onBlur()
                        }}
                      />
                    </FormControl>
                    <span aria-hidden className="pointer-events-none absolute inset-y-0 right-3 flex items-center text-sm text-muted-foreground">
                      {CURRENCY_SYMBOL}
                    </span>
                  </div>
                  <FormMessage />
                </FormItem>
              )}
            />
          ))}
        </div>
      </div>
    </SectionForm>
  )
}
