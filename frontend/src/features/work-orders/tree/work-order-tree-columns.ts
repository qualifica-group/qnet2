import type { ColDef, ValueFormatterParams } from 'ag-grid-community'
import type { TFunction } from 'i18next'
import { formatEuro } from '@/features/invoices/invoice-format'
import type { WorkOrderTreeRow } from '@/features/work-orders/tree/work-order-tree-rows'
import {
  WORK_ORDER_TREE_AMOUNT_FIELDS,
  WORK_ORDER_TREE_SORT_FIELDS,
  type WorkOrderTreeSortField,
} from '@/features/work-orders/tree/work-order-tree-settings'

const COUNT_FORMAT = new Intl.NumberFormat('it-IT')
const PERCENT_FORMAT = new Intl.NumberFormat('it-IT', { minimumFractionDigits: 1, maximumFractionDigits: 1 })
const PERCENT_FIELDS: ReadonlySet<WorkOrderTreeSortField> = new Set(['marginPct', 'collectedPct'])
const COUNT_FIELDS: ReadonlySet<WorkOrderTreeSortField> = new Set(['workOrders', 'clients'])
const METRIC_MIN_WIDTH = 96

function formatMetric(field: WorkOrderTreeSortField) {
  return ({ value }: ValueFormatterParams<WorkOrderTreeRow, number | null>): string => {
    if (value === null || value === undefined) {
      return ''
    }
    if (PERCENT_FIELDS.has(field)) {
      return `${PERCENT_FORMAT.format(value)}%`
    }
    return COUNT_FIELDS.has(field) ? COUNT_FORMAT.format(value) : formatEuro(value)
  }
}

/**
 * The fixed metric columns of the Albero (spec 0445, D-7), the amount ones only
 * when the server sends them (D-11). The sort chosen in "Ordina per" is applied
 * descending; a header click still sorts any column.
 */
export function buildWorkOrderTreeColumns(
  t: TFunction,
  amountsVisible: boolean,
  sortField: WorkOrderTreeSortField,
): ColDef<WorkOrderTreeRow>[] {
  return WORK_ORDER_TREE_SORT_FIELDS.filter((field) => amountsVisible || !WORK_ORDER_TREE_AMOUNT_FIELDS.has(field)).map(
    (field) => ({
      colId: field,
      field,
      headerName: t(`workOrders.tree.columns.${field}`),
      type: 'rightAligned',
      minWidth: METRIC_MIN_WIDTH,
      flex: 1,
      sort: field === sortField ? 'desc' : null,
      sortingOrder: ['desc', 'asc', null],
      valueFormatter: formatMetric(field),
      getQuickFilterText: () => '',
    }),
  )
}
