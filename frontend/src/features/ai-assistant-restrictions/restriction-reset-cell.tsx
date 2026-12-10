import type { ICellRendererParams } from 'ag-grid-community'
import { Button } from '@/components/ui/button'
import type { UserGridRow } from '@/features/ai-assistant-restrictions/restriction-grid-row'

interface ResetCellParams extends ICellRendererParams<UserGridRow> {
  label: string
  onReset: (id: number) => void
}

/** "Back to group": clears the four own settings of the row; off when the row has none. */
export function ResetCell({ data, label, onReset }: ResetCellParams) {
  if (!data) return null
  return (
    <Button type="button" variant="outline" size="xs" disabled={!data.hasOwn} onClick={() => onReset(data.id)}>
      {label}
    </Button>
  )
}
