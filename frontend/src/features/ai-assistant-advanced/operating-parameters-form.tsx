import { useEffect } from 'react'
import { zodResolver } from '@hookform/resolvers/zod'
import { useForm } from 'react-hook-form'
import { useTranslation } from 'react-i18next'
import { z } from 'zod'
import type { TFunction } from 'i18next'
import { Button } from '@/components/ui/button'
import { Form, FormControl, FormField, FormItem, FormLabel, FormMessage } from '@/components/ui/form'
import { Input } from '@/components/ui/input'
import { buildChanges, parseParameterDraft } from '@/features/ai-assistant-advanced/changes'
import type { OperatingParameter, OperatingParameterChanges } from '@/features/ai-assistant-advanced/contracts'

interface OperatingParametersFormProps {
  parameters: OperatingParameter[]
  saving: boolean
  onSave: (changes: OperatingParameterChanges) => void
  /** Texts the server gave per parameter name (range or queue cross-check). */
  serverErrors?: Record<string, string>
}

const NO_SERVER_ERRORS: Record<string, string> = {}

/** Parameter names have dots, which i18next reads as nesting. */
const labelKey = (name: string) => `parameters.${name.replaceAll('.', '_')}`

/** One text per parameter, in the order of the list: blank restores the default, anything else must fit the range of the definition. */
function buildSchema(parameters: OperatingParameter[], t: TFunction) {
  return z.object({
    items: z.array(z.string()).superRefine((items, context) => {
      items.forEach((text, index) => {
        const parameter = parameters[index]
        if (text.trim() !== '' && parseParameterDraft(parameter, text) === null) {
          context.addIssue({ code: 'custom', path: [index], message: t('invalid', { min: parameter.min, max: parameter.max }) })
        }
      })
    }),
  })
}

type FormValues = z.infer<ReturnType<typeof buildSchema>>

/** The "Advanced" form, drawn from the definitions the API lists: groups in their order of appearance. */
export function OperatingParametersForm({ parameters, saving, onSave, serverErrors = NO_SERVER_ERRORS }: OperatingParametersFormProps) {
  const { t } = useTranslation('aiAssistantAdvanced')
  const form = useForm<FormValues>({
    resolver: zodResolver(buildSchema(parameters, t)),
    defaultValues: { items: parameters.map((parameter) => String(parameter.value)) },
  })
  const groups = [...new Set(parameters.map((parameter) => parameter.group))]

  // The server reports by parameter name; the form fields are positions in the list.
  useEffect(() => {
    parameters.forEach((parameter, index) => {
      if (serverErrors[parameter.name]) form.setError(`items.${index}`, { type: 'server', message: serverErrors[parameter.name] })
    })
  }, [form, parameters, serverErrors])

  const submit = form.handleSubmit(({ items }) => {
    const drafts = Object.fromEntries(parameters.map((parameter, index) => [parameter.name, items[index]]))
    onSave(buildChanges(parameters, drafts).changes)
  })

  return (
    <Form {...form}>
      <form noValidate onSubmit={submit} className="flex flex-col gap-4">
        <p className="text-sm text-muted-foreground">{t('description')}</p>
        {/* Locked while saving: the answer remounts the form, an edit made meanwhile would be lost */}
        <fieldset disabled={saving} className="m-0 flex min-w-0 flex-col gap-4 border-0 p-0">
        {groups.map((group) => (
          <section key={group} className="flex flex-col gap-3">
            <h3 className="text-base font-medium">{t(`groups.${group}`, { defaultValue: group })}</h3>
            <div className="grid gap-3 sm:grid-cols-2">
              {parameters.map((parameter, index) => {
                if (parameter.group !== group) return null
                const unit = t(`units.${parameter.unit}`, { defaultValue: parameter.unit })
                return (
                  <FormField
                    key={parameter.name}
                    control={form.control}
                    name={`items.${index}`}
                    render={({ field }) => (
                      <FormItem className="gap-1">
                        <FormLabel>{t(labelKey(parameter.name), { defaultValue: parameter.name })}</FormLabel>
                        <FormControl>
                          <Input type="number" step={parameter.type === 'float' ? 'any' : 1} min={parameter.min} max={parameter.max} {...field} />
                        </FormControl>
                        <p className="flex flex-wrap gap-x-3 text-xs text-muted-foreground">
                          <span>{t('range', { min: parameter.min, max: parameter.max, unit })}</span>
                          <span>{t('defaultValue', { value: parameter.default })}</span>
                        </p>
                        <FormMessage className="text-xs" />
                      </FormItem>
                    )}
                  />
                )
              })}
            </div>
          </section>
        ))}
        </fieldset>
        <div>
          <Button type="submit" disabled={saving}>
            {saving ? t('saving') : t('save')}
          </Button>
        </div>
      </form>
    </Form>
  )
}
