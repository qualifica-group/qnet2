import { useCallback, useMemo, useState } from 'react'
import { useTranslation } from 'react-i18next'
import type { GridApi } from 'ag-grid-community'
import {
  WORK_ORDER_TREE_NONE_KEY,
  useWorkOrderTree,
  type WorkOrderTreeDimension,
} from '@/features/work-orders/tree/work-order-tree-api'
import {
  buildTreeRows,
  deriveTreeMetrics,
  type WorkOrderTreeLabelResolver,
  type WorkOrderTreeRow,
} from '@/features/work-orders/tree/work-order-tree-rows'
import { WORK_ORDER_TREE_AMOUNT_FIELDS } from '@/features/work-orders/tree/work-order-tree-settings'
import { useWorkOrderTreeSettings } from '@/features/work-orders/tree/use-work-order-tree-settings'

const EMPTY_ROWS: WorkOrderTreeRow[] = []
const TOTAL_ROW_ID = '__total__'
/** Sort used when the chosen one is an amount the actor cannot see. */
const FALLBACK_SORT_FIELD = 'workOrders'

/**
 * The state of the Albero tab (spec 0445): settings, the server tree turned into
 * grid rows with their names, the grand total row and the grid commands.
 */
export function useWorkOrderTreeView(parentCategoryId: number | null) {
  const { t } = useTranslation()
  const { settings, setLevels, setSortField, reset } = useWorkOrderTreeSettings()
  const tree = useWorkOrderTree(settings.levels, parentCategoryId)
  const [searchText, setSearchText] = useState('')
  const [gridApi, setGridApi] = useState<GridApi<WorkOrderTreeRow> | null>(null)

  const labelFor = useCallback<WorkOrderTreeLabelResolver>(
    (dimension, key, label) => {
      if (key === WORK_ORDER_TREE_NONE_KEY) {
        return t('workOrders.tree.notAvailable')
      }
      return dimension === 'work_phase' ? t(`enums.work_order_work_phase.${key}`) : (label ?? t('workOrders.tree.notAvailable'))
    },
    [t],
  )

  const data = tree.data
  const rows = useMemo(() => (data ? buildTreeRows(data.nodes, labelFor) : EMPTY_ROWS), [data, labelFor])
  const totalRow = useMemo<WorkOrderTreeRow | null>(
    () =>
      data
        ? {
            id: TOTAL_ROW_ID,
            path: [],
            depth: -1,
            dimension: data.levels[0] as WorkOrderTreeDimension,
            key: TOTAL_ROW_ID,
            label: t('workOrders.tree.totalRow'),
            ...deriveTreeMetrics(data.total),
          }
        : null,
    [data, t],
  )

  const amountsVisible = data?.amounts_visible ?? false
  const sortField =
    amountsVisible || !WORK_ORDER_TREE_AMOUNT_FIELDS.has(settings.sortField) ? settings.sortField : FALLBACK_SORT_FIELD

  const exportCsv = useCallback(() => {
    gridApi?.exportDataAsCsv({ fileName: `${t('workOrders.tree.csvFileName')}.csv` })
  }, [gridApi, t])

  // "Reimposta": default levels and sort, no search, every node collapsed.
  const resetAll = useCallback(() => {
    reset()
    setSearchText('')
    gridApi?.collapseAll()
  }, [gridApi, reset])

  return {
    levels: settings.levels,
    setLevels,
    sortField,
    setSortField,
    amountsVisible,
    rows,
    totalRow,
    generatedAt: data?.generated_at ?? null,
    isLoading: tree.isPending,
    isError: tree.isError,
    isFetching: tree.isFetching,
    refresh: tree.refetch,
    searchText,
    setSearchText,
    setGridApi,
    expandAll: () => gridApi?.expandAll(),
    collapseAll: () => gridApi?.collapseAll(),
    exportCsv,
    resetAll,
  }
}
