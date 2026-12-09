import type { CustomCellRendererProps } from 'ag-grid-react'
import { Eye } from 'lucide-react'
import { Button } from '@/components/ui/button'
import type { TreeRecord } from '@/features/tree/tree-api'

/** What the cells reach through the grid `context`. */
export interface TreeRecordGridContext {
  onOpenRecord: (id: number) => void
  /** Label of the eye, e.g. "Apri la commessa". */
  openLabel: string
  recordName: (record: TreeRecord) => string
}

/** The eye: opens the record in the modal. */
export function TreeRecordOpenCell({ data, context }: CustomCellRendererProps<TreeRecord, unknown, TreeRecordGridContext>) {
  if (!data) {
    return null
  }
  return (
    <Button
      type="button"
      variant="ghost"
      size="icon-xs"
      aria-label={`${context.openLabel}: ${context.recordName(data)}`}
      title={context.openLabel}
      onClick={() => context.onOpenRecord(data.id)}
    >
      <Eye />
    </Button>
  )
}
