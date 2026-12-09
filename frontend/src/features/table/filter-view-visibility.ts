import { Lock, UserCheck, Users } from 'lucide-react'
import type { FilterViewVisibility } from '@/features/table/types'

/** One glyph per visibility (spec 0455), shared by the picker and the saved-filter rows. */
export const FILTER_VIEW_VISIBILITY_ICONS: Record<FilterViewVisibility, typeof Lock> = {
  private: Lock,
  shared: Users,
  users: UserCheck,
}

/** i18n key of each visibility's label. */
export const FILTER_VIEW_VISIBILITY_LABEL_KEYS: Record<FilterViewVisibility, string> = {
  private: 'table.visibilityPrivate',
  shared: 'table.visibilityShared',
  users: 'table.visibilityUsers',
}
