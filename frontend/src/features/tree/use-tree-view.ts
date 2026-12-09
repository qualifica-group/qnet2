import { useCallback, useMemo, useState } from 'react'
import { useTranslation } from 'react-i18next'
import type { GridApi } from 'ag-grid-community'
import { TREE_NONE_KEY, useTree } from '@/features/tree/tree-api'
import type { TreeModule } from '@/features/tree/tree-config'
import { buildTreeRows, deriveTreeMetrics, visibleTreeMetrics, type TreeLabelResolver, type TreeRow } from '@/features/tree/tree-rows'
import { useTreeSettings } from '@/features/tree/use-tree-settings'

const EMPTY_ROWS: TreeRow[] = []
const TOTAL_ROW_ID = '__total__'

/**
 * The state of the "Albero" tab (specs 0445, 0447): settings, the server tree
 * turned into grid rows with their names, the columns the actor may see, the
 * grand total row and the grid commands.
 */
export function useTreeView(module: TreeModule, parentCategoryId: number | null) {
  const { t } = useTranslation()
  const { settings, setLevels, setSortField, reset } = useTreeSettings(module)
  const tree = useTree(module.domain, settings.levels, parentCategoryId)
  const [searchText, setSearchText] = useState('')
  const [gridApi, setGridApi] = useState<GridApi<TreeRow> | null>(null)

  const labelFor = useCallback<TreeLabelResolver>(
    (dimension, key, label) => {
      if (key === TREE_NONE_KEY) {
        return t('tree.notAvailable')
      }
      return module.translateKey?.(t, dimension, key) ?? label ?? t('tree.notAvailable')
    },
    [module, t],
  )

  const data = tree.data
  const metrics = useMemo(() => visibleTreeMetrics(module.metrics, data?.total ?? null), [module.metrics, data])
  const rows = useMemo(() => (data ? buildTreeRows(data.nodes, labelFor, metrics) : EMPTY_ROWS), [data, labelFor, metrics])
  const totalRow = useMemo<TreeRow | null>(
    () =>
      data
        ? {
            id: TOTAL_ROW_ID,
            path: [],
            depth: -1,
            dimension: data.levels[0],
            key: TOTAL_ROW_ID,
            label: t('tree.totalRow'),
            metrics: deriveTreeMetrics(data.total, metrics),
          }
        : null,
    [data, metrics, t],
  )

  // A sort on a column the actor cannot see falls back on the record count.
  const sortField = metrics.some((metric) => metric.id === settings.sortField) ? settings.sortField : module.metrics[0].id

  const exportCsv = useCallback(() => {
    gridApi?.exportDataAsCsv({ fileName: `${t(`tree.modules.${module.i18nKey}.csvFileName`)}.csv` })
  }, [gridApi, module.i18nKey, t])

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
    metrics,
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
