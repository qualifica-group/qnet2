import type { ColDef, ValueFormatterParams } from 'ag-grid-community'
import type { TFunction } from 'i18next'
import { formatEuro } from '@/features/invoices/invoice-format'
import type { WorkOrderTreeMemberRow } from '@/features/work-orders/tree/use-work-order-tree-node-dialog'
import { WorkOrderTreeMemberOpenCell } from '@/features/work-orders/tree/work-order-tree-member-open-cell'

const OPEN_COLUMN_WIDTH = 52
const AMOUNT_MIN_WIDTH = 110

function formatAmount({ value }: ValueFormatterParams<WorkOrderTreeMemberRow, number | null>): string {
  return value === null || value === undefined ? '' : formatEuro(value)
}

/** Columns of the node popup (spec 0445, D-15): the commessa, its client and statuses, the amounts when visible. */
export function buildWorkOrderTreeMemberColumns(t: TFunction, amountsVisible: boolean): ColDef<WorkOrderTreeMemberRow>[] {
  const text = (field: 'code' | 'title' | 'client' | 'workflow_status', label: string, flex: number): ColDef<WorkOrderTreeMemberRow> => ({
    field,
    headerName: t(`workOrders.tree.members.columns.${label}`),
    flex,
    minWidth: 120,
    tooltipField: field,
  })
  const amount = (field: 'revenue' | 'mol' | 'collected'): ColDef<WorkOrderTreeMemberRow> => ({
    field,
    headerName: t(`workOrders.tree.columns.${field}`),
    type: 'rightAligned',
    minWidth: AMOUNT_MIN_WIDTH,
    flex: 1,
    valueFormatter: formatAmount,
  })

  return [
    {
      colId: 'open',
      headerName: '',
      width: OPEN_COLUMN_WIDTH,
      minWidth: OPEN_COLUMN_WIDTH,
      maxWidth: OPEN_COLUMN_WIDTH,
      sortable: false,
      resizable: false,
      cellRenderer: WorkOrderTreeMemberOpenCell,
    },
    text('code', 'code', 1),
    text('title', 'title', 3),
    text('client', 'client', 2),
    {
      field: 'work_phase',
      headerName: t('workOrders.tree.members.columns.workPhase'),
      flex: 1,
      minWidth: 120,
      valueFormatter: ({ value }) => (value ? t(`enums.work_order_work_phase.${value}`, { defaultValue: value }) : ''),
    },
    text('workflow_status', 'workflowStatus', 2),
    ...(amountsVisible ? [amount('revenue'), amount('mol'), amount('collected')] : []),
  ]
}
