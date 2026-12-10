import { useState, type FormEvent } from 'react'
import { useTranslation } from 'react-i18next'
import { Button } from '@/components/ui/button'
import { Input } from '@/components/ui/input'
import { Label } from '@/components/ui/label'
import { buildChanges } from '@/features/ai-assistant-advanced/changes'
import type { OperatingParameter, OperatingParameterChanges } from '@/features/ai-assistant-advanced/contracts'

interface OperatingParametersFormProps {
  parameters: OperatingParameter[]
  saving: boolean
  onSave: (changes: OperatingParameterChanges) => void
  /** Texts the server gave per parameter name (range or queue cross-check). */
  serverErrors?: Record<string, string>
}

/** Parameter names have dots, which i18next reads as nesting. */
const labelKey = (name: string) => `parameters.${name.replaceAll('.', '_')}`

/** The "Advanced" form, drawn from the definitions the API lists: groups in their order of appearance. */
export function OperatingParametersForm({ parameters, saving, onSave, serverErrors = {} }: OperatingParametersFormProps) {
  const { t } = useTranslation('aiAssistantAdvanced')
  const [drafts, setDrafts] = useState<Record<string, string>>({})
  const [invalid, setInvalid] = useState<string[]>([])
  const groups = [...new Set(parameters.map((parameter) => parameter.group))]

  function submit(event: FormEvent) {
    event.preventDefault()
    const result = buildChanges(parameters, drafts)
    setInvalid(result.invalid)
    if (result.invalid.length === 0) onSave(result.changes)
  }

  return (
    <form noValidate onSubmit={submit} className="flex flex-col gap-4">
      <p className="text-sm text-muted-foreground">{t('description')}</p>
      {groups.map((group) => (
        <section key={group} className="flex flex-col gap-3">
          <h3 className="text-base font-medium">{t(`groups.${group}`, { defaultValue: group })}</h3>
          <div className="grid gap-3 sm:grid-cols-2">
            {parameters
              .filter((parameter) => parameter.group === group)
              .map((parameter) => {
                const unit = t(`units.${parameter.unit}`, { defaultValue: parameter.unit })
                const error = invalid.includes(parameter.name)
                  ? t('invalid', { min: parameter.min, max: parameter.max })
                  : serverErrors[parameter.name]
                return (
                  <div key={parameter.name} className="flex flex-col gap-1">
                    <Label htmlFor={`param-${parameter.name}`}>{t(labelKey(parameter.name), { defaultValue: parameter.name })}</Label>
                    <Input
                      id={`param-${parameter.name}`}
                      type="number"
                      step={parameter.type === 'float' ? 'any' : 1}
                      min={parameter.min}
                      max={parameter.max}
                      value={drafts[parameter.name] ?? String(parameter.value)}
                      aria-invalid={error ? true : undefined}
                      onChange={(event) => setDrafts({ ...drafts, [parameter.name]: event.target.value })}
                    />
                    <p className="flex flex-wrap gap-x-3 text-xs text-muted-foreground">
                      <span>{t('range', { min: parameter.min, max: parameter.max, unit })}</span>
                      <span>{t('defaultValue', { value: parameter.default })}</span>
                    </p>
                    {error ? <p className="text-xs text-destructive">{error}</p> : null}
                  </div>
                )
              })}
          </div>
        </section>
      ))}
      <div>
        <Button type="submit" disabled={saving}>
          {saving ? t('saving') : t('save')}
        </Button>
      </div>
    </form>
  )
}
