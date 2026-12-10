import type { AiAction } from '@/features/ai-assistant-restrictions/types'

export interface RestrictionCell {
  checked: boolean
  /** Shown checked and not changeable: the reading is forbidden, which forbids the rest. */
  locked: boolean
  /** The person has an own setting here, which stands in place of the group's. */
  own?: boolean
}

/** What the two grids share: a name, four boxes and who changed the row last. */
export interface RestrictionGridRow {
  id: number
  name: string
  cells: Record<AiAction, RestrictionCell>
  lastChange: string
}

export type ToggleRestriction = (id: number, action: AiAction, checked: boolean) => void

export interface UserGridRow extends RestrictionGridRow {
  roles: string
  /** At least one of the four own settings is set: "Back to group" has something to clear. */
  hasOwn: boolean
}
