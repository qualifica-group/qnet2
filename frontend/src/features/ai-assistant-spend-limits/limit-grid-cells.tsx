import type { ICellRendererParams } from 'ag-grid-community'
import { amountErrorId } from '@/features/ai-assistant-spend-limits/limit-editor-support'
import { SpendAmountField } from '@/features/ai-assistant-spend-limits/spend-amount-field'
import { SpendResetButton } from '@/features/ai-assistant-spend-limits/spend-reset-button'

/** What the cells of the people and function grids need of a row: the other columns are read by `field`. */
interface LimitGridRow {
  id: number
  name: string
  resetting?: boolean
  [field: string]: unknown
}

interface AmountCellParams extends ICellRendererParams<LimitGridRow> {
  /** Column of the row that holds the typed amount. */
  field: string
  /** The field names itself by row (and column), as the boxes of the permissions grid do. */
  label: (name: string) => string
  onChange: (id: number, text: string) => void
}

export function AmountCell({ data, field, label, onChange }: AmountCellParams) {
  if (!data) return null
  return <SpendAmountField cell={{ errorId: amountErrorId(data.id, field) }} label={label(data.name)} value={String(data[field])} onChange={(text) => onChange(data.id, text)} />
}

interface ResetCellParams extends ICellRendererParams<LimitGridRow> {
  onReset: (id: number) => void
}

export function ResetCell({ data, onReset }: ResetCellParams) {
  if (!data) return null
  return <SpendResetButton subjectName={data.name} onConfirm={() => onReset(data.id)} isPending={data.resetting} />
}
