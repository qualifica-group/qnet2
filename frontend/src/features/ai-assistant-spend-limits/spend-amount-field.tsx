import { useId } from 'react'
import { useTranslation } from 'react-i18next'
import { Input } from '@/components/ui/input'
import { Label } from '@/components/ui/label'
import { formatAmountText, isValidAmountText } from '@/features/ai-assistant-spend-limits/amount'

const CURRENCY_SYMBOL = '$'

interface SpendAmountFieldProps {
  label: string
  /** The text as typed: empty is "no limit". */
  value: string
  onChange: (text: string) => void
  hint?: string
  disabled?: boolean
  /** The label stays for assistive technology only: a cell of a grid names itself by row and column. */
  hideLabel?: boolean
}

/** A limit in dollars: the text as typed, the amount written the Italian way when the field is left, the error beside it. */
export function SpendAmountField({ label, value, onChange, hint, disabled, hideLabel }: SpendAmountFieldProps) {
  const { t } = useTranslation('aiAssistantSpendLimits')
  const id = useId()
  const errorId = `${id}-error`
  const invalid = !isValidAmountText(value)

  return (
    <div className="flex flex-col gap-1">
      <Label htmlFor={id} className={hideLabel ? 'sr-only' : undefined}>{label}</Label>
      <div className="relative max-w-xs">
        <Input
          id={id}
          inputMode="decimal"
          autoComplete="off"
          className="pr-8"
          placeholder={t('amountField.placeholder')}
          value={value}
          disabled={disabled}
          aria-invalid={invalid || undefined}
          aria-describedby={invalid ? errorId : undefined}
          onChange={(event) => onChange(event.target.value)}
          onBlur={() => onChange(formatAmountText(value))}
        />
        <span aria-hidden className="pointer-events-none absolute inset-y-0 right-3 flex items-center text-sm text-muted-foreground">
          {CURRENCY_SYMBOL}
        </span>
      </div>
      {invalid ? (
        <span id={errorId} role="alert" className="text-xs text-destructive">{t('amountField.invalid')}</span>
      ) : hint ? (
        <span className="text-xs text-muted-foreground">{hint}</span>
      ) : null}
    </div>
  )
}
