import { useTranslation } from 'react-i18next'
import { useForm } from 'react-hook-form'
import { zodResolver } from '@hookform/resolvers/zod'
import { z } from 'zod'
import type { TFunction } from 'i18next'
import { Button } from '@/components/ui/button'
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card'
import { Form, FormControl, FormField, FormItem, FormLabel, FormMessage } from '@/components/ui/form'
import { Input } from '@/components/ui/input'
import { Textarea } from '@/components/ui/textarea'
import { EMPTY_SCREEN_NAMESPACE } from '@/features/ai-assistant-settings/empty-screen-texts'

/** Same limits and count as the backend `AiEmptyScreen`. */
const TEXT_MAX = 600
const SUGGESTION_MAX = 160
const SUGGESTIONS = 3
const LOCALES = ['it', 'en'] as const

export interface EmptyScreenLocaleValue {
  text: string
  suggestions: string[]
}

export type EmptyScreenValues = Record<(typeof LOCALES)[number], EmptyScreenLocaleValue>

function buildSchema(t: TFunction) {
  const required = (max: number) =>
    z.string().trim().min(1, t('validation.required')).max(max, t('validation.max', { max }))
  const perLocale = z.object({
    text: required(TEXT_MAX),
    suggestions: z.array(required(SUGGESTION_MAX)).length(SUGGESTIONS),
  })
  return z.object({ it: perLocale, en: perLocale })
}

interface Props {
  value: EmptyScreenValues
  isSaving: boolean
  onSave: (values: EmptyScreenValues) => void
}

/**
 * Settings section "Empty screen": text and three suggestions per language. It gets the saved values
 * as props and hands the edited ones to `onSave`: the connection to the API belongs to the settings page.
 */
export function EmptyScreenSection({ value, isSaving, onSave }: Props) {
  const { t } = useTranslation(EMPTY_SCREEN_NAMESPACE)
  const form = useForm<EmptyScreenValues>({ resolver: zodResolver(buildSchema(t)), defaultValues: value })

  return (
    <Card className="gap-2 p-3">
      <CardHeader className="p-0">
        <CardTitle className="text-base">{t('title')}</CardTitle>
        <CardDescription>{t('description')}</CardDescription>
      </CardHeader>
      <CardContent className="p-0">
        <Form {...form}>
          <form onSubmit={form.handleSubmit((values) => onSave(values))} className="flex flex-col gap-3" noValidate>
            {LOCALES.map((locale) => (
              <fieldset key={locale} className="flex flex-col gap-2">
                <legend className="text-sm font-semibold">{t(`language.${locale}`)}</legend>
                <FormField
                  control={form.control}
                  name={`${locale}.text`}
                  render={({ field }) => (
                    <FormItem>
                      <FormLabel>{t('text')}</FormLabel>
                      <FormControl>
                        <Textarea rows={2} {...field} />
                      </FormControl>
                      <FormMessage />
                    </FormItem>
                  )}
                />
                {Array.from({ length: SUGGESTIONS }, (_, index) => (
                  <FormField
                    key={index}
                    control={form.control}
                    name={`${locale}.suggestions.${index}`}
                    render={({ field }) => (
                      <FormItem>
                        <FormLabel>{t('suggestion', { number: index + 1 })}</FormLabel>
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
            <p className="text-xs text-muted-foreground">{t('suggestionRoles')}</p>
            <div className="flex justify-end">
              <Button type="submit" disabled={isSaving}>
                {t(isSaving ? 'actions.saving' : 'actions.save')}
              </Button>
            </div>
          </form>
        </Form>
      </CardContent>
    </Card>
  )
}
