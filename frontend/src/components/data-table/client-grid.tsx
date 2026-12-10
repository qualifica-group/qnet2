import { useCallback, useContext, useMemo, useState } from 'react'
import { useTranslation } from 'react-i18next'
import { AgGridReact } from 'ag-grid-react'
import type {
  ColDef,
  ColumnMovedEvent,
  ColumnVisibleEvent,
  GetRowIdParams,
  GridReadyEvent,
  RowClassRules,
} from 'ag-grid-community'
import { AG_GRID_LOCALE_EN, AG_GRID_LOCALE_IT } from '@ag-grid-community/locale'
import { setupAgGrid } from '@/components/data-table/ag-grid-setup'
import { buildSideBar } from '@/components/data-table/data-table-overlays'
import { buildDataTableTheme, estimateGridHeight } from '@/components/data-table/data-table-theme'
import { AuthContext } from '@/features/auth/auth-context'
import { useUiScale } from '@/features/appearance/ui-scale-context'
import {
  clientGridColumnsKey,
  gridStateFromColumns,
  readClientGridColumns,
  storedColumnsFromState,
  writeClientGridColumns,
} from '@/features/table/client-grid-columns-storage'

setupAgGrid()

/**
 * Same framed surface as the shared `TableView` block, so every small grid reads like the other tables of the app.
 * AG Grid sets `content-visibility: auto` on its wrapper: off screen the browser skips the subtree, no resize is
 * observed and flex columns stay hidden (`ag-delay-render`) until the grid is scrolled into view. These grids are
 * small, so they stay rendered and appear laid out when the page opens.
 */
const GRID_FRAME_CLASS =
  'overflow-hidden rounded-xl border border-border bg-card shadow-sm [&_.ag-root-wrapper]:[content-visibility:visible]!'

interface ClientGridProps<T> {
  columnDefs: ColDef<T>[]
  rowData: T[]
  getRowId: (data: T) => string
  /** Names the grid for assistive technology; the frame becomes a region. */
  label?: string
  /** A click or Enter on a row. Without it the rows are not interactive and take no cell focus. */
  onRowActivate?: (data: T) => void
  rowClassRules?: RowClassRules<T>
  /** The grid is sized to its rows, within these bounds, and scrolls inside its frame beyond the maximum. */
  minRows?: number
  maxRows?: number
  /**
   * Adds the side panel «Columns» of the shared table and keeps each person's choice of columns in the browser,
   * under `storageKey`. Without it the grid has no panel and no persistence.
   */
  columnsPanel?: { storageKey: string }
  onGridReady?: (event: GridReadyEvent<T>) => void
}

const SIDE_BAR = buildSideBar(false)

/** Client-side AG Grid with the app theme and locale, sized to its rows; shared by the catalog, cost and provider grids. */
export function ClientGrid<T>({
  columnDefs,
  rowData,
  getRowId,
  label,
  onRowActivate,
  rowClassRules,
  minRows = 1,
  maxRows = Number.POSITIVE_INFINITY,
  columnsPanel,
  onGridReady,
}: ClientGridProps<T>) {
  const { i18n } = useTranslation()
  const { factor } = useUiScale()
  const theme = useMemo(() => buildDataTableTheme(factor), [factor])
  const localeText = i18n.language.startsWith('it') ? AG_GRID_LOCALE_IT : AG_GRID_LOCALE_EN
  const height = estimateGridHeight(Math.min(Math.max(rowData.length, minRows), maxRows), factor)
  const interactive = onRowActivate !== undefined

  const userId = useContext(AuthContext)?.user?.id
  const columnsKey = columnsPanel && userId !== undefined ? clientGridColumnsKey(userId, columnsPanel.storageKey) : null
  // Read once, at grid creation: the grid owns the layout afterwards.
  const [initialState] = useState(() => (columnsPanel ? gridStateFromColumns(readClientGridColumns(columnsKey)) : undefined))
  const saveColumns = useCallback(
    (event: ColumnVisibleEvent<T> | ColumnMovedEvent<T>) => {
      if (event.source !== 'api' && !(event.type === 'columnMoved' && !event.finished)) {
        writeClientGridColumns(columnsKey, storedColumnsFromState(event.api.getColumnState()))
      }
    },
    [columnsKey],
  )

  return (
    <div aria-label={label} className={GRID_FRAME_CLASS} role={label ? 'region' : undefined} style={{ height }}>
      <AgGridReact<T>
        columnDefs={columnDefs}
        getRowId={(params: GetRowIdParams<T>) => getRowId(params.data)}
        initialState={initialState}
        localeText={localeText}
        maintainColumnOrder
        onColumnMoved={columnsPanel ? saveColumns : undefined}
        onColumnVisible={columnsPanel ? saveColumns : undefined}
        onGridReady={onGridReady}
        onCellKeyDown={
          interactive
            ? (event) => {
                if (event.data && event.event instanceof KeyboardEvent && event.event.key === 'Enter') {
                  onRowActivate(event.data)
                }
              }
            : undefined
        }
        onRowClicked={interactive ? (event) => event.data && onRowActivate(event.data) : undefined}
        rowClass={interactive ? 'cursor-pointer' : undefined}
        rowClassRules={rowClassRules}
        rowData={rowData}
        sideBar={columnsPanel ? SIDE_BAR : undefined}
        suppressCellFocus={!interactive}
        suppressContextMenu
        theme={theme}
      />
    </div>
  )
}
