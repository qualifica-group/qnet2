import type { ColDef } from 'ag-grid-community'
import type { TFunction } from 'i18next'
import { functionAmountLabel } from '@/features/ai-assistant-spend-limits/limit-editor-support'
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
    width: 140,
    sortable: false,
    // The two headers that matter are long: without the menu button they read whole
    suppressHeaderMenuButton: true,
    cellRenderer: AmountCell,
    cellRendererParams: { field: colId, label: (name: string) => functionAmountLabel(t, name, colId), onChange },
  })

  return [
    { colId: 'name', ...text('name'), headerName: t('functions.columns.name'), width: 130, pinned: 'left' },
    { colId: 'type', ...text('typeLabel'), headerName: t('functions.columns.type'), width: 95 },
    { colId: 'members', ...text('membersCount'), headerName: t('functions.columns.members'), width: 85, type: 'numericColumn' },
    amount('amountText', actions.onAmountChange),
    amount('memberText', actions.onMemberAmountChange),
    { colId: 'spent', ...text('spent'), headerName: t('functions.columns.spent'), width: 90, type: 'numericColumn' },
    { colId: 'nextReset', ...text('nextReset'), headerName: t('functions.columns.nextReset'), width: 120 },
    { colId: 'lastReset', ...text('lastReset'), headerName: t('functions.columns.lastReset'), width: 125 },
    {
      colId: 'reset',
      headerName: t('functions.columns.reset'),
      width: 100,
      sortable: false,
      cellRenderer: ResetCell,
      cellRendererParams: { onReset: actions.onReset },
    },
  ]
}
