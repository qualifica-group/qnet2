import { useMemo } from 'react'
import { useTranslation } from 'react-i18next'
import { AgGridReact } from 'ag-grid-react'
import type { ColDef, GetRowIdParams, RowClassRules } from 'ag-grid-community'
import { AG_GRID_LOCALE_EN, AG_GRID_LOCALE_IT } from '@ag-grid-community/locale'
import { setupAgGrid } from '@/components/data-table/ag-grid-setup'
import { buildDataTableTheme, estimateGridHeight } from '@/components/data-table/data-table-theme'
import { useUiScale } from '@/features/appearance/ui-scale-context'

setupAgGrid()

/** Same framed surface as the shared `TableView` block, so the grids read like every other table of the app. */
const GRID_FRAME_CLASS = 'overflow-hidden rounded-xl border border-border bg-card shadow-sm'

/** The grid shows this many rows at most before it scrolls inside its frame. */
const MAX_VISIBLE_ROWS = 12
const MIN_VISIBLE_ROWS = 3

interface CatalogGridProps<T> {
  label: string
  columnDefs: ColDef<T>[]
  rowData: T[]
  getRowId: (data: T) => string
  /** A click or Enter on a row. */
  onRowActivate: (data: T) => void
  rowClassRules?: RowClassRules<T>
}

/** Client-side AG Grid with the app theme and locale, shared by the families and the models grids. */
export function CatalogGrid<T>({ label, columnDefs, rowData, getRowId, onRowActivate, rowClassRules }: CatalogGridProps<T>) {
  const { i18n } = useTranslation()
  const { factor } = useUiScale()
  const theme = useMemo(() => buildDataTableTheme(factor), [factor])
  const localeText = i18n.language.startsWith('it') ? AG_GRID_LOCALE_IT : AG_GRID_LOCALE_EN
  const height = estimateGridHeight(Math.min(Math.max(rowData.length, MIN_VISIBLE_ROWS), MAX_VISIBLE_ROWS), factor)

  return (
    <div aria-label={label} className={GRID_FRAME_CLASS} role="region" style={{ height }}>
      <AgGridReact<T>
        columnDefs={columnDefs}
        getRowId={(params: GetRowIdParams<T>) => getRowId(params.data)}
        localeText={localeText}
        maintainColumnOrder
        onCellKeyDown={(event) => {
          if (event.data && event.event instanceof KeyboardEvent && event.event.key === 'Enter') {
            onRowActivate(event.data)
          }
        }}
        onRowClicked={(event) => event.data && onRowActivate(event.data)}
        rowClass="cursor-pointer"
        rowClassRules={rowClassRules}
        rowData={rowData}
        suppressContextMenu
        theme={theme}
      />
    </div>
  )
}
