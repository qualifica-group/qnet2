import { zodResolver } from '@hookform/resolvers/zod'
import { useTranslation } from 'react-i18next'
import { FormControl, FormField, FormItem, FormLabel, FormMessage } from '@/components/ui/form'
import { Input } from '@/components/ui/input'
import { Textarea } from '@/components/ui/textarea'
import {
  buildEmptyScreenSchema,
  EMPTY_SCREEN_LOCALES,
  EMPTY_SCREEN_SUGGESTIONS,
  toEmptyScreenPayload,
  toEmptyScreenValues,
  type EmptyScreenFormValues,
} from '@/features/ai-assistant-settings/sections/empty-screen/empty-screen-form'
import { SectionForm } from '@/features/ai-assistant-settings/sections/section-form'
import type { SectionComponent } from '@/features/ai-assistant-settings/sections/section-definition'
import { useSectionForm } from '@/features/ai-assistant-settings/sections/use-section-form'

const SUGGESTION_INDEXES = Array.from({ length: EMPTY_SCREEN_SUGGESTIONS }, (_, index) => index)

/** Text and three suggestions the chat shows in a new conversation, per language. */
export const EmptyScreenSection: SectionComponent<'empty_screen'> = ({ data }) => {
  const { t } = useTranslation('aiAssistantSettings')
  const { form, onSubmit, isPending } = useSectionForm<'empty_screen', EmptyScreenFormValues>({
    section: 'empty_screen',
    resolver: zodResolver(buildEmptyScreenSchema(t)),
    defaultValues: toEmptyScreenValues(data),
    toValues: toEmptyScreenValues,
    toPayload: toEmptyScreenPayload,
  })

  return (
    <SectionForm
      form={form}
      onSubmit={onSubmit}
      isPending={isPending}
      title={t('emptyScreen.title')}
      description={t('emptyScreen.description')}
      contentClassName="flex flex-col gap-3"
    >
      {EMPTY_SCREEN_LOCALES.map((locale) => (
        <fieldset key={locale} className="flex flex-col gap-2">
          <legend className="text-sm font-semibold">{t(`emptyScreen.language.${locale}`)}</legend>
          <FormField
            control={form.control}
            name={`${locale}.text`}
            render={({ field }) => (
              <FormItem>
                <FormLabel>{t('emptyScreen.text')}</FormLabel>
                <FormControl>
                  <Textarea rows={2} {...field} />
                </FormControl>
                <FormMessage />
              </FormItem>
            )}
          />
          {SUGGESTION_INDEXES.map((index) => (
            <FormField
              key={index}
              control={form.control}
              name={`${locale}.suggestions.${index}`}
              render={({ field }) => (
                <FormItem>
                  <FormLabel>{t('emptyScreen.suggestion', { number: index + 1 })}</FormLabel>
                  <FormControl>
                    <Input {...field} />
                  </FormControl>
                  <FormMessage />
                </FormItem>
              )}
            />
          ))}
        </fieldset>
      ))}
      <p className="text-xs text-muted-foreground">{t('emptyScreen.suggestionRoles')}</p>
    </SectionForm>
  )
}
