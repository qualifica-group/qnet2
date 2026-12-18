import { useCallback, useRef } from 'react'
import { useTranslation } from 'react-i18next'
import { toast } from 'sonner'
import type { GridApi, ModelUpdatedEvent, SelectionChangedEvent } from 'ag-grid-community'
import { collectSelectedRows, isSelectAllOn, rowsWithoutExcluded } from '@/components/data-table/row-selection'
import type { SelectAllDatasource } from '@/components/data-table/data-table-props'
import { SELECT_ALL_MAX_ROWS, type MatchingRows } from '@/features/table/matching-rows'
import type { TableRow } from '@/features/table/types'
import type { TableSelection } from '@/features/table/use-bulk-actions-slot'

interface UseGridRowSelectionArgs {
  datasource: SelectAllDatasource
  onSelectionChanged?: (selection: TableSelection) => void
  isRowSelectable?: (row: TableRow) => boolean
}

interface GridRowSelectionHandlers {
  handleSelectionChanged: (event: SelectionChangedEvent<TableRow>) => void
  /** Reloads a header "select all" when the query behind it changes (AG Grid keeps the flag across filters). */
  syncSelectAll: (event: ModelUpdatedEvent<TableRow>) => void
}

/**
 * The grid's selection as ids plus row data. A ticked row is read from the grid; the header
 * "select all" covers every row of the query in AG Grid's SSRM, loaded or not, so those rows are
 * fetched from the server (at most `SELECT_ALL_MAX_ROWS`, user decision 2026-12-17) and the rows
 * unticked afterwards are left out.
 */
export function useGridRowSelection({
  datasource,
  onSelectionChanged,
  isRowSelectable,
}: UseGridRowSelectionArgs): GridRowSelectionHandlers {
  const { t } = useTranslation()
  // The rows picked one by one survive a search or a filter change (see `collectSelectedRows`).
  const selectedRowsRef = useRef<Map<string, TableRow>>(new Map())
  // The rows of the last "select all", for the query they were loaded under.
  const matchingRef = useRef<{ signature: string; rows: TableRow[] } | null>(null)
  // The query a "select all" is loading right now, and a token that drops a superseded load.
  const loadingSignatureRef = useRef<string | null>(null)
  const loadTokenRef = useRef(0)

  const publish = useCallback(
    (rows: TableRow[]) => {
      selectedRowsRef.current = new Map(rows.map((row) => [String(row.id), row]))
      onSelectionChanged?.({ ids: rows.map((row) => row.id), rows })
    },
    [onSelectionChanged],
  )

  const publishSelectAll = useCallback(
    (api: GridApi<TableRow>, rows: TableRow[]) => {
      const selectable = isRowSelectable ? rows.filter(isRowSelectable) : rows
      publish(rowsWithoutExcluded(api, selectable))
    },
    [isRowSelectable, publish],
  )

  const loadSelectAll = useCallback(
    async (api: GridApi<TableRow>, signature: string) => {
      // Step 1: one load per query; the actions wait for it
      loadingSignatureRef.current = signature
      const token = ++loadTokenRef.current
      onSelectionChanged?.({ ids: [], rows: [], loading: true })

      // Step 2: the rows of the query, unless a newer selection superseded this load
      try {
        const result: MatchingRows = (await datasource.fetchMatchingRows?.(SELECT_ALL_MAX_ROWS)) ?? { status: 'loaded', rows: [] }
        if (token !== loadTokenRef.current || api.isDestroyed()) {
          return
        }
        loadingSignatureRef.current = null
        if (result.status === 'tooMany') {
          toast.warning(t('table.selectAllTooMany', { count: result.total, max: SELECT_ALL_MAX_ROWS }))
          api.deselectAll()
          return
        }
        matchingRef.current = { signature, rows: result.rows }
        publishSelectAll(api, result.rows)
      } catch {
        if (token === loadTokenRef.current && !api.isDestroyed()) {
          loadingSignatureRef.current = null
          toast.error(t('table.selectAllFailed'))
          api.deselectAll()
        }
      }
    },
    [datasource, onSelectionChanged, publishSelectAll, t],
  )

  const resolveSelectAll = useCallback(
    (api: GridApi<TableRow>) => {
      const signature = datasource.matchingRowsSignature?.() ?? null
      if (signature === null || loadingSignatureRef.current === signature) {
        return
      }
      if (matchingRef.current?.signature === signature) {
        publishSelectAll(api, matchingRef.current.rows)
        return
      }
      void loadSelectAll(api, signature)
    },
    [datasource, loadSelectAll, publishSelectAll],
  )

  const handleSelectionChanged = useCallback(
    (event: SelectionChangedEvent<TableRow>) => {
      if (isSelectAllOn(event.api)) {
        resolveSelectAll(event.api)
        return
      }
      // Rows picked one by one: a pending "select all" load no longer applies.
      loadTokenRef.current++
      loadingSignatureRef.current = null
      matchingRef.current = null
      publish([...collectSelectedRows(event.api, selectedRowsRef.current).values()])
    },
    [publish, resolveSelectAll],
  )

  const syncSelectAll = useCallback(
    (event: ModelUpdatedEvent<TableRow>) => {
      if (isSelectAllOn(event.api) && datasource.matchingRowsSignature?.() !== matchingRef.current?.signature) {
        resolveSelectAll(event.api)
      }
    },
    [datasource, resolveSelectAll],
  )

  return { handleSelectionChanged, syncSelectAll }
}
