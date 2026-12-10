import type { ColDef } from 'ag-grid-community'
import type { TFunction } from 'i18next'
import { ActionCell } from '@/features/ai-assistant-restrictions/restriction-action-cell'
import type { RestrictionGridRow, ToggleRestriction } from '@/features/ai-assistant-restrictions/restriction-grid-row'
import { AI_ACTIONS, type RestrictionAuthor } from '@/features/ai-assistant-restrictions/types'

/** The name column plus one box column per action, in the order of the spec. */
export function restrictionColumns<T extends RestrictionGridRow>(t: TFunction, onToggle: ToggleRestriction): ColDef<T>[] {
  return [
    { colId: 'name', valueGetter: ({ data }) => data?.name, headerName: t('columns.name'), flex: 2, minWidth: 150, tooltipValueGetter: ({ data }) => data?.name },
    ...AI_ACTIONS.map(
      (action): ColDef<T> => ({
        colId: action,
        headerName: t(`columns.${action}`),
        minWidth: 150,
        flex: 1,
        sortable: false,
        suppressHeaderMenuButton: true,
        cellRenderer: ActionCell,
        cellRendererParams: { action, actionLabel: t(`columns.${action}`), ownLabel: t('own.mark'), onToggle },
      }),
    ),
  ]
}

export function lastChangeColumn<T extends RestrictionGridRow>(t: TFunction): ColDef<T> {
  return { colId: 'lastChange', valueGetter: ({ data }) => data?.lastChange, headerName: t('columns.lastChange'), flex: 2, minWidth: 170, tooltipValueGetter: ({ data }) => data?.lastChange }
}

/** "Author, date" of the last change, or the dash of a row nobody changed. */
export function formatLastChange(
  item: { updated_at: string | null; updated_by: RestrictionAuthor | null },
  locale: string,
  t: TFunction,
): string {
  if (!item.updated_at || !item.updated_by) return t('neverChanged')
  return t('lastChange', { name: item.updated_by.name, date: new Date(item.updated_at).toLocaleString(locale) })
}
