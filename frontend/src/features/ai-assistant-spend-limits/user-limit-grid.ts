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
    text('name', t('users.columns.name'), { flex: 2, minWidth: 150 }),
    text('functions', t('users.columns.functions'), { flex: 2, minWidth: 140 }),
    {
      colId: 'own',
      headerName: t('users.columns.own'),
      minWidth: 140,
      sortable: false,
      cellRenderer: AmountCell,
      cellRendererParams: { field: 'ownText', label: (name: string) => t('users.ownFor', { name }), onChange: onOwnChange },
    },
    text('effective', t('users.columns.effective'), { minWidth: 120 }),
    text('origin', t('users.columns.origin'), { flex: 1, minWidth: 140 }),
    text('spent', t('users.columns.spent'), { minWidth: 110 }),
    text('nextReset', t('users.columns.nextReset'), { flex: 1, minWidth: 160 }),
    text('lastReset', t('users.columns.lastReset'), { flex: 2, minWidth: 190 }),
    { colId: 'reset', headerName: t('users.columns.reset'), minWidth: 120, sortable: false, cellRenderer: ResetCell, cellRendererParams: { onReset } },
  ]
}
