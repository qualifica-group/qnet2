import type { ColDef, ValueFormatterParams } from 'ag-grid-community'
import type { TFunction } from 'i18next'
import { formatEuro } from '@/features/invoices/invoice-format'
import type { TreeMetric } from '@/features/tree/tree-config'
import type { TreeRow } from '@/features/tree/tree-rows'

const COUNT_FORMAT = new Intl.NumberFormat('it-IT')
const PERCENT_FORMAT = new Intl.NumberFormat('it-IT', { minimumFractionDigits: 1, maximumFractionDigits: 1 })
const METRIC_MIN_WIDTH = 96

function formatMetric(metric: TreeMetric) {
  return ({ value }: ValueFormatterParams<TreeRow, number | null>): string => {
    if (value === null || value === undefined) {
      return ''
    }
    if (metric.format === 'percent') {
      return `${PERCENT_FORMAT.format(value)}%`
    }
    return metric.format === 'count' ? COUNT_FORMAT.format(value) : formatEuro(value)
  }
}

/**
 * The metric columns of the tree the actor may see. The sort chosen in
 * "Ordina per" is applied descending; a header click still sorts any column.
 */
export function buildTreeColumns(t: TFunction, metrics: readonly TreeMetric[], sortField: string): ColDef<TreeRow>[] {
  return metrics.map((metric) => ({
    colId: metric.id,
    headerName: t(`tree.columns.${metric.id}`),
    valueGetter: ({ data }) => data?.metrics[metric.id] ?? null,
    type: 'rightAligned',
    minWidth: METRIC_MIN_WIDTH,
    flex: 1,
    sort: metric.id === sortField ? 'desc' : null,
    sortingOrder: ['desc', 'asc', null],
    valueFormatter: formatMetric(metric),
    getQuickFilterText: () => '',
  }))
}
