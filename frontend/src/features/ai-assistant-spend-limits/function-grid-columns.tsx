import type { ColDef } from 'ag-grid-community'
import type { TFunction } from 'i18next'
import { AmountCell, ResetCell } from '@/features/ai-assistant-spend-limits/limit-grid-cells'

/** What the grid shows of one function: texts already formatted, so the cells only draw. */
export interface FunctionGridRow {
  id: number
  name: string
  typeLabel: string
  membersCount: number
  amountText: string
  memberText: string
  spent: string
  nextReset: string
  lastReset: string
  resetting: boolean
}

export interface FunctionGridActions {
  onAmountChange: (id: number, text: string) => void
  onMemberAmountChange: (id: number, text: string) => void
  onReset: (id: number) => void
}

const text = (field: keyof FunctionGridRow): Pick<ColDef<FunctionGridRow>, 'valueGetter' | 'tooltipValueGetter'> => ({
  valueGetter: ({ data }) => data?.[field],
  tooltipValueGetter: ({ data }) => String(data?.[field] ?? ''),
})

export function functionColumns(t: TFunction, actions: FunctionGridActions): ColDef<FunctionGridRow>[] {
  const amount = (colId: 'amountText' | 'memberText', onChange: FunctionGridActions['onAmountChange']): ColDef<FunctionGridRow> => ({
    colId,
    headerName: t(`functions.columns.${colId}`),
    minWidth: 170,
    flex: 1,
    sortable: false,
    cellRenderer: AmountCell,
    cellRendererParams: { field: colId, label: (name: string) => `${name} — ${t(`functions.columns.${colId}`)}`, onChange },
  })

  return [
    { colId: 'name', ...text('name'), headerName: t('functions.columns.name'), flex: 2, minWidth: 150 },
    { colId: 'type', ...text('typeLabel'), headerName: t('functions.columns.type'), flex: 1, minWidth: 120 },
    { colId: 'members', ...text('membersCount'), headerName: t('functions.columns.members'), minWidth: 90, type: 'numericColumn' },
    amount('amountText', actions.onAmountChange),
    amount('memberText', actions.onMemberAmountChange),
    { colId: 'spent', ...text('spent'), headerName: t('functions.columns.spent'), minWidth: 100, type: 'numericColumn' },
    { colId: 'nextReset', ...text('nextReset'), headerName: t('functions.columns.nextReset'), flex: 1, minWidth: 150 },
    { colId: 'lastReset', ...text('lastReset'), headerName: t('functions.columns.lastReset'), flex: 2, minWidth: 190 },
    {
      colId: 'reset',
      headerName: t('functions.columns.reset'),
      minWidth: 120,
      sortable: false,
      cellRenderer: ResetCell,
      cellRendererParams: { onReset: actions.onReset },
    },
  ]
}
