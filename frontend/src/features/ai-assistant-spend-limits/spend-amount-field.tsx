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
  /**
   * The field sits in a cell of a grid: a row is lower than a field, so it is drawn small, its label stays for assistive
   * technology only (the cell names itself by row and column) and its refusal is written by the tab under this id.
   */
  cell?: { errorId: string }
}


/** A limit in dollars: the text as typed, the amount written the Italian way when the field is left, the error beside it. */
export function SpendAmountField({ label, value, onChange, hint, disabled, cell }: SpendAmountFieldProps) {
  const { t } = useTranslation('aiAssistantSpendLimits')
  const id = useId()
  const errorId = cell?.errorId ?? `${id}-error`
  const invalid = !isValidAmountText(value)

  return (
    <div className={cell ? 'flex h-full items-center' : 'flex flex-col gap-1'}>
      <Label htmlFor={id} className={cell ? 'sr-only' : undefined}>{label}</Label>
      <div className={cell ? 'relative w-full' : 'relative max-w-xs'}>
        <Input
          id={id}
          inputMode="decimal"
          autoComplete="off"
          className={cell ? 'h-6 px-2 pr-6 text-xs md:text-xs' : 'pr-8'}
          placeholder={t('amountField.placeholder')}
          value={value}
          disabled={disabled}
          aria-invalid={invalid || undefined}
          aria-describedby={invalid ? errorId : undefined}
          onChange={(event) => onChange(event.target.value)}
          onBlur={() => onChange(formatAmountText(value))}
        />
        <span aria-hidden className={cn('pointer-events-none absolute inset-y-0 flex items-center text-muted-foreground', cell ? 'right-2 text-xs' : 'right-3 text-sm')}>
          {CURRENCY_SYMBOL}
        </span>
      </div>
      {cell ? null : invalid ? (
        <span id={errorId} role="alert" className="text-xs text-destructive">{t('amountField.invalid')}</span>
      ) : hint ? (
        <span className="text-xs text-muted-foreground">{hint}</span>
      ) : null}
    </div>
  )
}
