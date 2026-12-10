import type { ColDef } from 'ag-grid-community'
import type { TFunction } from 'i18next'
import { AmountCell, ResetCell } from '@/features/ai-assistant-spend-limits/limit-grid-cells'

export interface UserLimitGridRow {
  id: number
  name: string
  functions: string
  /** The own limit as typed. */
  ownText: string
  /** At least an own limit is typed or saved: the filter "only own limits" keeps the row. */
  hasOwn: boolean
  effective: string
  origin: string
  spent: string
  nextReset: string
  lastReset: string
}

const text = (field: keyof UserLimitGridRow, headerName: string, extra: Partial<ColDef<UserLimitGridRow>> = {}): ColDef<UserLimitGridRow> => ({
  colId: field,
  valueGetter: ({ data }) => data?.[field],
  tooltipValueGetter: ({ data }) => String(data?.[field] ?? ''),
  headerName,
  ...extra,
})

/** Person, functions, own limit (a field), limit in force and where it comes from, spent, next and last reset, "Reset now". */
export function userLimitColumns(t: TFunction, onOwnChange: (id: number, text: string) => void, onReset: (id: number) => void): ColDef<UserLimitGridRow>[] {
  return [
    text('name', t('users.columns.name'), { width: 130, pinned: 'left' }),
    text('functions', t('users.columns.functions'), { width: 100 }),
    {
      colId: 'own',
      headerName: t('users.columns.own'),
      width: 140,
      suppressHeaderMenuButton: true,
      sortable: false,
      cellRenderer: AmountCell,
      cellRendererParams: { field: 'ownText', label: (name: string) => t('users.ownFor', { name }), onChange: onOwnChange },
    },
    text('effective', t('users.columns.effective'), { width: 100 }),
    text('origin', t('users.columns.origin'), { width: 110 }),
    text('spent', t('users.columns.spent'), { width: 90 }),
    text('nextReset', t('users.columns.nextReset'), { width: 130 }),
    text('lastReset', t('users.columns.lastReset'), { width: 140 }),
    { colId: 'reset', headerName: t('users.columns.reset'), width: 110, sortable: false, cellRenderer: ResetCell, cellRendererParams: { onReset } },
  ]
}
