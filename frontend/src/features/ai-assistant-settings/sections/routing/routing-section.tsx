import { zodResolver } from '@hookform/resolvers/zod'
import { useTranslation } from 'react-i18next'
import { FormControl, FormDescription, FormField, FormItem, FormLabel } from '@/components/ui/form'
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select'
import { Switch } from '@/components/ui/switch'
import {
  DATA_COLLECTIONS,
  ROUTING_SORTS,
  routingSchema,
  toRoutingPayload,
  toRoutingValues,
  type RoutingFormValues,
} from '@/features/ai-assistant-settings/sections/routing/routing-form'
import { SectionForm } from '@/features/ai-assistant-settings/sections/section-form'
import type { SectionComponent } from '@/features/ai-assistant-settings/sections/section-definition'
import { useSectionForm } from '@/features/ai-assistant-settings/sections/use-section-form'

/** Routing sent to OpenRouter as the `provider` object of every request. */
export const RoutingSection: SectionComponent<'routing'> = ({ data }) => {
  const { t } = useTranslation('aiAssistantSettings')
  const { form, onSubmit, isPending } = useSectionForm<'routing', RoutingFormValues>({
    section: 'routing',
    resolver: zodResolver(routingSchema),
    defaultValues: toRoutingValues(data),
    toValues: toRoutingValues,
    toPayload: toRoutingPayload,
  })

  return (
    <SectionForm form={form} onSubmit={onSubmit} isPending={isPending} title={t('routing.title')} description={t('routing.description')}>
      <div className="grid gap-3 sm:grid-cols-2">
        <FormField
          control={form.control}
          name="zdr"
          render={({ field }) => (
            <FormItem className="flex items-start justify-between gap-3">
              <div className="flex flex-col gap-0.5">
                <FormLabel>{t('routing.zdr')}</FormLabel>
                <FormDescription>{t('routing.zdrHint')}</FormDescription>
              </div>
              <FormControl>
                <Switch checked={field.value} onCheckedChange={field.onChange} />
              </FormControl>
            </FormItem>
          )}
        />
        <FormField
          control={form.control}
          name="require_parameters"
          render={({ field }) => (
            <FormItem className="flex items-start justify-between gap-3">
              <div className="flex flex-col gap-0.5">
                <FormLabel>{t('routing.requireParameters')}</FormLabel>
                <FormDescription>{t('routing.requireParametersHint')}</FormDescription>
              </div>
              <FormControl>
                <Switch checked={field.value} onCheckedChange={field.onChange} />
              </FormControl>
            </FormItem>
          )}
        />
        <FormField
          control={form.control}
          name="data_collection"
          render={({ field }) => (
            <FormItem>
              <FormLabel>{t('routing.dataCollection')}</FormLabel>
              <Select value={field.value} onValueChange={field.onChange}>
                <FormControl>
                  <SelectTrigger className="w-full">
                    <SelectValue />
                  </SelectTrigger>
                </FormControl>
                <SelectContent>
                  {DATA_COLLECTIONS.map((option) => (
                    <SelectItem key={option} value={option}>
                      {t(`routing.dataCollectionOptions.${option}`)}
                    </SelectItem>
                  ))}
                </SelectContent>
              </Select>
            </FormItem>
          )}
        />
        <FormField
          control={form.control}
          name="sort"
          render={({ field }) => (
            <FormItem>
              <FormLabel>{t('routing.sort')}</FormLabel>
              <Select value={field.value} onValueChange={field.onChange}>
                <FormControl>
                  <SelectTrigger className="w-full">
                    <SelectValue />
                  </SelectTrigger>
                </FormControl>
                <SelectContent>
                  {ROUTING_SORTS.map((option) => (
                    <SelectItem key={option} value={option}>
                      {t(`routing.sortOptions.${option}`)}
                    </SelectItem>
                  ))}
                </SelectContent>
              </Select>
            </FormItem>
          )}
        />
      </div>
    </SectionForm>
  )
}
