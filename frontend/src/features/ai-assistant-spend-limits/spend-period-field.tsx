import { useId } from 'react'
import { useTranslation } from 'react-i18next'
import { Label } from '@/components/ui/label'
import { SegmentedControl } from '@/components/ui/segmented-control'
import { SPEND_PERIODS, type SpendPeriod } from '@/features/ai-assistant-spend-limits/types'

interface SpendPeriodFieldProps {
  value: SpendPeriod
  onChange: (period: SpendPeriod) => void
  disabled?: boolean
}

/** Daily, weekly or monthly: the period of a tab, shared by the three tabs. */
export function SpendPeriodField({ value, onChange, disabled }: SpendPeriodFieldProps) {
  const { t } = useTranslation('aiAssistantSpendLimits')
  const labelId = useId()
  const options = SPEND_PERIODS.map((period) => ({ value: period, label: t(`periodField.${period}`) }))

  return (
    <div className="flex flex-col gap-1">
      <Label id={labelId} className="text-xs text-muted-foreground">{t('periodField.label')}</Label>
      <SegmentedControl aria-labelledby={labelId} value={value} options={options} onValueChange={onChange} disabled={disabled} className="max-w-md" />
    </div>
  )
}
