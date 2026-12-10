import { useMemo } from 'react'
import { useTranslation } from 'react-i18next'
import { AgGridReact } from 'ag-grid-react'
import type { ColDef, GetRowIdParams, GridOptions, RowClassRules } from 'ag-grid-community'
import { AG_GRID_LOCALE_EN, AG_GRID_LOCALE_IT } from '@ag-grid-community/locale'
import { setupAgGrid } from '@/components/data-table/ag-grid-setup'
import { buildDataTableTheme, estimateGridHeight } from '@/components/data-table/data-table-theme'
import { useUiScale } from '@/features/appearance/ui-scale-context'

setupAgGrid()

/** Same framed surface as the shared `TableView` block, so every small grid reads like the other tables of the app. */
const GRID_FRAME_CLASS = 'overflow-hidden rounded-xl border border-border bg-card shadow-sm'

interface ClientGridProps<T> {
  columnDefs: ColDef<T>[]
  rowData: T[]
  getRowId: (data: T) => string
  /** Names the grid for assistive technology; the frame becomes a region. */
  label?: string
  /** A click or Enter on a row. Without it the rows are not interactive and take no cell focus. */
  onRowActivate?: (data: T) => void
  rowClassRules?: RowClassRules<T>
  getRowClass?: GridOptions<T>['getRowClass']
  /** The grid is sized to its rows, within these bounds, and scrolls inside its frame beyond the maximum. */
  minRows?: number
  maxRows?: number
}

/** Client-side AG Grid with the app theme and locale, sized to its rows; shared by the catalog, cost and provider grids. */
export function ClientGrid<T>({
  columnDefs,
  rowData,
  getRowId,
  label,
  onRowActivate,
  rowClassRules,
  getRowClass,
  minRows = 1,
  maxRows = Number.POSITIVE_INFINITY,
}: ClientGridProps<T>) {
  const { i18n } = useTranslation()
  const { factor } = useUiScale()
  const theme = useMemo(() => buildDataTableTheme(factor), [factor])
  const localeText = i18n.language.startsWith('it') ? AG_GRID_LOCALE_IT : AG_GRID_LOCALE_EN
  const height = estimateGridHeight(Math.min(Math.max(rowData.length, minRows), maxRows), factor)
  const interactive = onRowActivate !== undefined

  return (
    <div aria-label={label} className={GRID_FRAME_CLASS} role={label ? 'region' : undefined} style={{ height }}>
      <AgGridReact<T>
        columnDefs={columnDefs}
        getRowClass={getRowClass}
        getRowId={(params: GetRowIdParams<T>) => getRowId(params.data)}
        localeText={localeText}
        maintainColumnOrder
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
        suppressCellFocus={!interactive}
        suppressContextMenu
        theme={theme}
      />
    </div>
  )
}
