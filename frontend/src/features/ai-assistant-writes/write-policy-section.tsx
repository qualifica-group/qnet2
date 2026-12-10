import { useState } from 'react'
import { useTranslation } from 'react-i18next'
import { Button } from '@/components/ui/button'
import { Input } from '@/components/ui/input'
import {
  WRITE_CLASSES,
  type WritePolicy,
  type WritePolicyField,
  type WritePolicyFieldError,
  type WritePolicyFormValues,
  type WritePolicyView,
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
  values: WritePolicyFormValues
  error: WritePolicyFieldError | undefined
  onChange: (field: WritePolicyField, value: string) => void
}

function PolicyField({ field, label, ceiling, unit = 1, values, error, onChange }: FieldProps) {
  const { t } = useTranslation('aiAssistantWrites')
  return (
    <label className="flex flex-col gap-1 text-xs">
      <span>{label}</span>
      <Input
        type="number"
        min={0}
        value={values[field]}
        aria-invalid={error !== undefined}
        onChange={(event) => onChange(field, event.target.value)}
      />
      {ceiling !== null ? <span className="text-muted-foreground">{t('section.ceiling', { max: ceiling / unit })}</span> : null}
    </label>
  )
}

/**
 * Section «Scritture» of the settings of the assistant (spec 0456, ADR 0030): threshold per class, window,
 * largest group, hourly and daily limits, each with the ceiling the connector states. A value above a
 * ceiling is refused here with a fixed text; the server and the connector refuse it again.
 */
export function WritePolicySection({ view, isSaving, saveError, onSave }: Props) {
  const { t } = useTranslation('aiAssistantWrites')
  const [values, setValues] = useState(() => policyToForm(view.policy))
  const [errors, setErrors] = useState<Partial<Record<WritePolicyField, WritePolicyFieldError>>>({})
  const { ceilings } = view
  const reason = UNKNOWN_REASONS.find((known) => known === view.ceilings_reason) ?? DEFAULT_UNKNOWN_REASON
  const shownError = Object.values(errors)[0] ?? saveError

  const change = (field: WritePolicyField, value: string) => setValues((current) => ({ ...current, [field]: value }))
  const save = () => {
    const result = validateWritePolicyForm(values, ceilings)
    setErrors(result.ok ? {} : result.errors)
    if (result.ok) {
      onSave(result.policy)
    }
  }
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
            values={values}
            error={errors[field]}
            onChange={change}
          />
        )
      })}
    </fieldset>
  )

  return (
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
      {perClassFields(t('section.threshold'), 'threshold', 'soglia')}
      <div className="grid gap-3 sm:grid-cols-2">
        <PolicyField field="window_minutes" label={t('section.window')} ceiling={ceilings?.finestra_ms ?? null} unit={60_000} values={values} error={errors.window_minutes} onChange={change} />
        <PolicyField field="max_group" label={t('section.maxGroup')} ceiling={ceilings?.gruppo_massimo ?? null} values={values} error={errors.max_group} onChange={change} />
      </div>
      {perClassFields(t('section.hourLimit'), 'hour_limit', 'limite_ora')}
      {perClassFields(t('section.dayLimit'), 'day_limit', 'limite_giorno')}
      {shownError ? (
        <p role="alert" className="text-xs text-destructive">
          {t(`section.errors.${shownError}`)}
        </p>
      ) : null}
      <div>
        <Button type="button" size="sm" disabled={isSaving} onClick={save}>
          {t('section.save')}
        </Button>
      </div>
    </section>
  )
}
