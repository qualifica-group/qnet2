import type { ICellRendererParams } from 'ag-grid-community'
import type { FunctionGridRow } from '@/features/ai-assistant-spend-limits/function-grid-columns'
import { SpendAmountField } from '@/features/ai-assistant-spend-limits/spend-amount-field'
import { SpendResetButton } from '@/features/ai-assistant-spend-limits/spend-reset-button'

interface AmountCellParams extends ICellRendererParams<FunctionGridRow> {
  field: 'amountText' | 'memberText'
  columnLabel: string
  onChange: (id: number, text: string) => void
}

/** The field names itself by row and column ("Sales — Whole function"), as the boxes of the permissions grid do. */
export function AmountCell({ data, field, columnLabel, onChange }: AmountCellParams) {
  if (!data) return null
  return <SpendAmountField hideLabel label={`${data.name} — ${columnLabel}`} value={data[field]} onChange={(text) => onChange(data.id, text)} />
}

interface ResetCellParams extends ICellRendererParams<FunctionGridRow> {
  onReset: (id: number) => void
}

export function ResetCell({ data, onReset }: ResetCellParams) {
  if (!data) return null
  return <SpendResetButton subjectName={data.name} onConfirm={() => onReset(data.id)} isPending={data.resetting} />
}
