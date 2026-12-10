import { zodResolver } from '@hookform/resolvers/zod'
import { Fragment, type ReactNode } from 'react'
import { useForm, useWatch, type Control } from 'react-hook-form'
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
  MS_PER_MINUTE,
  WINDOW_MAX_MS,
  WINDOW_MIN_MS,
} from '@/features/ai-assistant-writes/write-policy-form'

const CLASS_SUFFIX = { creazione: 'create', modifica: 'modify', eliminazione: 'delete' } as const
const UNKNOWN_REASONS = ['not_configured', 'insecure', 'rejected', 'unreachable', 'malformed'] as const
const DEFAULT_UNKNOWN_REASON = 'unreachable'

export type WritePolicySaveError = 'invalid' | 'above_ceiling' | 'generic' | null

interface ClassRow {
  title: string
  prefix: 'threshold' | 'hour_limit' | 'day_limit'
  key: 'soglia' | 'limite_ora' | 'limite_giorno'
}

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
  /** Smallest value the contract takes; also tells it next to the field when it is not zero. */
  min?: number
  /** Largest value of the contract, when it is a small number worth telling. */
  max?: number
  /** Label kept for assistive technology only: the row and the column headers already say it. */
  hideLabel?: boolean
  control: Control<WritePolicyFormValues>
}

function PolicyField({ field, label, ceiling, unit = 1, min = 0, max, hideLabel = false, control }: FieldProps) {
  const { t } = useTranslation('aiAssistantWrites')
  // The ceiling of the connector, when known, is the one largest value told
  const upper = ceiling !== null ? ceiling / unit : max
  return (
    <FormField
      control={control}
      name={field}
      render={({ field: input }) => (
        <FormItem className="gap-1 text-xs">
          <FormLabel className={hideLabel ? 'sr-only' : 'text-xs'}>{label}</FormLabel>
          <FormControl>
            <Input type="number" min={min} step={unit === 1 ? 1 : 'any'} {...input} />
          </FormControl>
          {min > 0 && upper !== undefined ? <FormDescription className="text-xs">{t('section.range', { min, max: upper })}</FormDescription> : null}
          {min > 0 && upper === undefined ? <FormDescription className="text-xs">{t('section.minimum', { min })}</FormDescription> : null}
          {min === 0 && ceiling !== null ? <FormDescription className="text-xs">{t('section.ceiling', { max: ceiling / unit })}</FormDescription> : null}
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
  const perClassGrid = (rows: ClassRow[]) => (
    <div className="grid grid-cols-3 gap-x-2 gap-y-3">
      {WRITE_CLASSES.map((writeClass) => (
        <span key={writeClass} className="text-xs font-medium">
          {t(`section.classes.${writeClass}`)}
        </span>
      ))}
      {rows.map(({ title, prefix, key }) => (
        <Fragment key={prefix}>
          <span className="col-span-3 -mb-2 text-xs text-muted-foreground">{title}</span>
          {WRITE_CLASSES.map((writeClass) => {
            const field = `${prefix}_${CLASS_SUFFIX[writeClass]}` as WritePolicyField
            return (
              <PolicyField
                key={field}
                field={field}
                label={`${title}: ${t(`section.classes.${writeClass}`)}`}
                hideLabel
                ceiling={ceilings?.[key][writeClass] ?? null}
                control={form.control}
              />
            )
          })}
        </Fragment>
      ))}
    </div>
  )
  const windowText = useWatch({ control: form.control, name: 'window_minutes' })
  const minutes = Number(windowText)
  const minutesKnown = /^\d{1,15}$/.test(windowText.trim()) && minutes >= WINDOW_MIN_MS / MS_PER_MINUTE && minutes <= WINDOW_MAX_MS / MS_PER_MINUTE
  const confirmRows: ClassRow[] = [{ title: t('section.confirm.threshold'), prefix: 'threshold', key: 'soglia' }]
  const blockRows: ClassRow[] = [
    { title: t('section.block.hourLimit'), prefix: 'hour_limit', key: 'limite_ora' },
    { title: t('section.block.dayLimit'), prefix: 'day_limit', key: 'limite_giorno' },
  ]
  const box = (title: string, description: string, children: ReactNode) => (
    <fieldset className="flex min-w-0 flex-col gap-3 rounded-md border border-border p-3">
      <legend className="px-1 text-sm font-semibold">{title}</legend>
      <p className="text-xs text-muted-foreground">{description}</p>
      {children}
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
          {/* Locked while saving: the answer replaces the values, an edit made meanwhile would be lost */}
          <fieldset disabled={isSaving} className="m-0 flex min-w-0 flex-col gap-3 border-0 p-0">
          {box(
            t('section.confirm.title'),
            minutesKnown ? t('section.confirm.description', { minutes: t('section.confirm.minutesCount', { count: minutes }) }) : t('section.confirm.descriptionNoMinutes'),
            <>
              {perClassGrid(confirmRows)}
              <div className="grid gap-3 sm:grid-cols-2">
                <PolicyField field="window_minutes" label={t('section.confirm.window')} ceiling={ceilings?.finestra_ms ?? null} unit={MS_PER_MINUTE} min={WINDOW_MIN_MS / MS_PER_MINUTE} max={WINDOW_MAX_MS / MS_PER_MINUTE} control={form.control} />
                <PolicyField field="max_group" label={t('section.confirm.maxGroup')} ceiling={ceilings?.gruppo_massimo ?? null} min={1} control={form.control} />
              </div>
            </>,
          )}
          {box(t('section.block.title'), t('section.block.description'), perClassGrid(blockRows))}
          </fieldset>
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
