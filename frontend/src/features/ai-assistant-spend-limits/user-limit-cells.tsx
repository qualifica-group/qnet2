import type { ICellRendererParams } from 'ag-grid-community'
import { SpendAmountField } from '@/features/ai-assistant-spend-limits/spend-amount-field'
import { SpendResetButton } from '@/features/ai-assistant-spend-limits/spend-reset-button'
import type { UserLimitGridRow } from '@/features/ai-assistant-spend-limits/user-limit-grid'

interface AmountCellParams extends ICellRendererParams<UserLimitGridRow> {
  label: (name: string) => string
  onChange: (id: number, text: string) => void
}

export function AmountCell({ data, label, onChange }: AmountCellParams) {
  if (!data) return null
  return <SpendAmountField hideLabel label={label(data.name)} value={data.ownText} onChange={(text) => onChange(data.id, text)} />
}

interface ResetCellParams extends ICellRendererParams<UserLimitGridRow> {
  onReset: (id: number) => void
}

export function ResetCell({ data, onReset }: ResetCellParams) {
  if (!data) return null
  return <SpendResetButton subjectName={data.name} onConfirm={() => onReset(data.id)} />
}
