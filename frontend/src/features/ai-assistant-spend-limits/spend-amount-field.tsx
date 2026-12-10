import { useId } from 'react'
import { useTranslation } from 'react-i18next'
import { Input } from '@/components/ui/input'
import { Label } from '@/components/ui/label'
import { cn } from '@/lib/utils'
import { formatAmountText, isValidAmountText } from '@/features/ai-assistant-spend-limits/amount'

const CURRENCY_SYMBOL = '$'

interface SpendAmountFieldProps {
  label: string
  /** The text as typed: empty is "no limit". */
  value: string
  onChange: (text: string) => void
  hint?: string
  disabled?: boolean
  /** For a cell of a grid: the label is read and not shown, the error is read and the field turns red, no hint. */
  compact?: boolean
}

/** A limit in dollars: the text as typed, the amount written the Italian way when the field is left, the error beside it. */
export function SpendAmountField({ label, value, onChange, hint, disabled, compact }: SpendAmountFieldProps) {
  const { t } = useTranslation('aiAssistantSpendLimits')
  const id = useId()
  const errorId = `${id}-error`
  const invalid = !isValidAmountText(value)

  return (
    <div className={cn('flex flex-col gap-1', compact && 'w-full')}>
      <Label htmlFor={id} className={compact ? 'sr-only' : undefined}>{label}</Label>
      <div className={cn('relative', !compact && 'max-w-xs')}>
        <Input
          id={id}
          inputMode="decimal"
          autoComplete="off"
          className={cn('pr-8', compact && 'h-6 text-xs md:text-xs')}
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
        <span id={errorId} role="alert" className={cn('text-xs text-destructive', compact && 'sr-only')}>{t('amountField.invalid')}</span>
      ) : hint && !compact ? (
        <span className="text-xs text-muted-foreground">{hint}</span>
      ) : null}
    </div>
  )
}
