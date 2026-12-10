import { UserCheck } from 'lucide-react'
import type { ICellRendererParams } from 'ag-grid-community'
import { Checkbox } from '@/components/ui/checkbox'
import type { RestrictionGridRow, ToggleRestriction } from '@/features/ai-assistant-restrictions/restriction-grid-row'
import type { AiAction } from '@/features/ai-assistant-restrictions/types'

interface ActionCellParams extends ICellRendererParams<RestrictionGridRow> {
  action: AiAction
  actionLabel: string
  ownLabel: string
  onToggle: ToggleRestriction
}

/** The box says its state with the tick and with "disabled", the own setting with an icon and its text, never with colour alone; the name is row + action. */
export function ActionCell({ data, action, actionLabel, ownLabel, onToggle }: ActionCellParams) {
  if (!data) return null
  const cell = data.cells[action]
  return (
    <span className="flex h-full items-center justify-center">
      <Checkbox
        aria-label={`${data.name} — ${actionLabel}`}
        checked={cell.checked}
        disabled={cell.locked}
        onCheckedChange={(next) => onToggle(data.id, action, next === true)}
      />
      {cell.own ? (
        <span title={ownLabel} className="ml-1 inline-flex items-center text-primary">
          <UserCheck aria-hidden="true" className="size-3.5" />
          <span className="sr-only">{ownLabel}</span>
        </span>
      ) : null}
    </span>
  )
}
