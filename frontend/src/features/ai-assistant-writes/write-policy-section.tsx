import { zodResolver } from '@hookform/resolvers/zod'
import { useForm, type Control } from 'react-hook-form'
import { useTranslation } from 'react-i18next'
import { Button } from '@/components/ui/button'
import { Form, FormControl, FormDescription, FormField, FormItem, FormLabel, FormMessage } from '@/components/ui/form'
import { Input } from '@/components/ui/input'
import {
  WRITE_CLASSES,
  type WritePolicy,
  type WritePolicyField,
  type WritePolicyFormValues,
  type WritePolicyView,
  buildWritePolicySchema,
  policyToForm,
  validateWritePolicyForm,
} from '@/features/ai-assistant-writes/write-policy-form'

const CLASS_SUFFIX = { creazione: 'create', modifica: 'modify', eliminazione: 'delete' } as const
const UNKNOWN_REASONS = ['not_configured', 'insecure', 'rejected', 'unreachable', 'malformed'] as const
const DEFAULT_UNKNOWN_REASON = 'unreachable'

export type WritePolicySaveError = 'invalid' | 'above_ceiling' | 'generic' | null

interface Props {
  view: WritePolicyView
  isSaving: boolean
  saveError: WritePolicySaveError
  onSave: (policy: WritePolicy) => void
}

interface FieldProps {
  field: WritePolicyField
  label: string
  ceiling: number | null
  unit?: number
  control: Control<WritePolicyFormValues>
}

function PolicyField({ field, label, ceiling, unit = 1, control }: FieldProps) {
  const { t } = useTranslation('aiAssistantWrites')
  return (
    <FormField
      control={control}
      name={field}
      render={({ field: input }) => (
        <FormItem className="gap-1 text-xs">
          <FormLabel className="text-xs">{label}</FormLabel>
          <FormControl>
            <Input type="number" min={0} {...input} />
          </FormControl>
          {ceiling !== null ? <FormDescription className="text-xs">{t('section.ceiling', { max: ceiling / unit })}</FormDescription> : null}
          <FormMessage className="text-xs" />
        </FormItem>
      )}
    />
  )
}

/**
 * Section «Scritture» of the settings of the assistant (spec 0456, ADR 0030): threshold per class, window,
 * largest group, hourly and daily limits, each with the ceiling the connector states. A value above a
 * ceiling is refused here with a fixed text; the server and the connector refuse it again.
 */
export function WritePolicySection({ view, isSaving, saveError, onSave }: Props) {
  const { t } = useTranslation('aiAssistantWrites')
  const { ceilings } = view
  const form = useForm<WritePolicyFormValues>({
    resolver: zodResolver(buildWritePolicySchema(ceilings, t)),
    defaultValues: policyToForm(view.policy),
  })
  const reason = UNKNOWN_REASONS.find((known) => known === view.ceilings_reason) ?? DEFAULT_UNKNOWN_REASON

  const save = form.handleSubmit((values) => {
    const result = validateWritePolicyForm(values, ceilings)
    if (result.ok) {
      onSave(result.policy)
    }
  })
  const perClassFields = (title: string, prefix: 'threshold' | 'hour_limit' | 'day_limit', key: 'soglia' | 'limite_ora' | 'limite_giorno') => (
    <fieldset className="grid gap-3 sm:grid-cols-3">
      <legend className="mb-1 text-xs font-medium">{title}</legend>
      {WRITE_CLASSES.map((writeClass) => {
        const field = `${prefix}_${CLASS_SUFFIX[writeClass]}` as WritePolicyField
        return (
          <PolicyField
            key={field}
            field={field}
            label={`${title}: ${t(`section.classes.${writeClass}`)}`}
            ceiling={ceilings?.[key][writeClass] ?? null}
            control={form.control}
          />
        )
      })}
    </fieldset>
  )

  return (
    <Form {...form}>
      <section aria-label={t('section.title')} className="flex flex-col gap-3 rounded-lg border border-border bg-card p-3 text-sm shadow-sm">
        <header className="flex flex-col gap-0.5">
          <h2 className="text-base font-semibold">{t('section.title')}</h2>
          <p className="text-xs text-muted-foreground">{t('section.description')}</p>
          {ceilings === null ? (
            <p className="text-xs text-muted-foreground">
              {t(`section.ceilingUnknown.${reason}`)} {t('section.ceilingUnknownHint')}
            </p>
          ) : null}
        </header>
        <form noValidate onSubmit={save} className="flex flex-col gap-3">
          {perClassFields(t('section.threshold'), 'threshold', 'soglia')}
          <div className="grid gap-3 sm:grid-cols-2">
            <PolicyField field="window_minutes" label={t('section.window')} ceiling={ceilings?.finestra_ms ?? null} unit={60_000} control={form.control} />
            <PolicyField field="max_group" label={t('section.maxGroup')} ceiling={ceilings?.gruppo_massimo ?? null} control={form.control} />
          </div>
          {perClassFields(t('section.hourLimit'), 'hour_limit', 'limite_ora')}
          {perClassFields(t('section.dayLimit'), 'day_limit', 'limite_giorno')}
          {saveError ? (
            <p role="alert" className="text-xs text-destructive">
              {t(`section.errors.${saveError}`)}
            </p>
          ) : null}
          <div>
            <Button type="submit" size="sm" disabled={isSaving}>
              {t('section.save')}
            </Button>
          </div>
        </form>
      </section>
    </Form>
  )
}
