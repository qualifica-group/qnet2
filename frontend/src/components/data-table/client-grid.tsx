import { useMemo } from 'react'
import { useTranslation } from 'react-i18next'
import { AgGridReact } from 'ag-grid-react'
import type { CellKeyDownEvent, ColDef, SuppressKeyboardEventParams, ColumnMovedEvent, ColumnVisibleEvent, FullWidthCellKeyDownEvent, GetRowIdParams, GridReadyEvent, GridState, RowClassRules } from 'ag-grid-community'
import { AG_GRID_LOCALE_EN, AG_GRID_LOCALE_IT } from '@ag-grid-community/locale'
import { setupAgGrid } from '@/components/data-table/ag-grid-setup'
import { buildSideBar } from '@/components/data-table/data-table-overlays'
import { buildDataTableTheme, estimateGridHeight } from '@/components/data-table/data-table-theme'
import { useClientGridColumns } from '@/components/data-table/use-client-grid-columns'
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
  /** The cells hold a control (a box, a button): they take the focus, and Space or Enter presses the control of the focused cell. */
  interactiveCells?: boolean
  /** Headers read whole: a long one breaks into lines and the menu button that took its room is dropped. */
  fullHeaders?: boolean
  rowClassRules?: RowClassRules<T>
  /** The grid is sized to its rows, within these bounds, and scrolls inside its frame beyond the maximum. */
  minRows?: number
  maxRows?: number
  /**
   * Adds the side panel «Columns» of the shared table and keeps each person's choice of columns on the server,
   * under the table `domain` (the shared table's preferences). Without it the grid has no panel and no persistence.
   */
  columnsPanel?: { domain: string }
  onGridReady?: (event: GridReadyEvent<T>) => void
}

const SIDE_BAR = buildSideBar(false)

/** Client-side AG Grid with the app theme and locale, sized to its rows; shared by the catalog, cost and provider grids. */
export function ClientGrid<T>(props: ClientGridProps<T>) {
  return props.columnsPanel ? <PersistedColumnsGrid {...props} domain={props.columnsPanel.domain} /> : <GridFrame {...props} />
}

/** The grid that waits for the person's saved columns, so it opens on them. */
function PersistedColumnsGrid<T>({ domain, ...props }: ClientGridProps<T> & { domain: string }) {
  const { loading, initialState, saveColumns } = useClientGridColumns<T>(domain)
  return <GridFrame {...props} holdGrid={loading} initialState={initialState} onColumnsChanged={saveColumns} />
}

const TEXT_FIELD_SELECTOR = 'input:not([type]), input[type="text"], textarea'

const isTextField = (target: EventTarget | null): target is HTMLInputElement | HTMLTextAreaElement =>
  target instanceof HTMLElement && target.matches(TEXT_FIELD_SELECTOR)

/** Inside a text field of a cell the keys belong to the text; only Tab, Enter and Esc still reach the grid (spec 0458). */
const TEXT_FIELD_GRID_KEYS = ['Tab', 'Enter', 'Escape']
const INTERACTIVE_COLUMN_DEFAULTS: ColDef = {
  suppressKeyboardEvent: ({ event }: SuppressKeyboardEventParams) => isTextField(event.target) && !TEXT_FIELD_GRID_KEYS.includes(event.key),
}

const FULL_HEADER_DEFAULTS: ColDef = { wrapHeaderText: true, autoHeaderHeight: true, suppressHeaderMenuButton: true }

/** Only when the cell itself holds the focus: a focused control already answers to the browser. */
function pressCellControl(target: EventTarget | null) {
  if (target instanceof HTMLElement && target.role === 'gridcell') target.querySelector('button')?.click()
}

/** Enter or F2 on the cell goes into its text field; Enter or Esc in the field comes back to the cell, keeping what is written. */
function moveBetweenCellAndField(event: KeyboardEvent) {
  const { target, key } = event
  if (isTextField(target) && (key === 'Enter' || key === 'Escape')) {
    target.closest<HTMLElement>('[role="gridcell"]')?.focus()
    event.preventDefault()
  } else if (target instanceof HTMLElement && target.role === 'gridcell' && (key === 'Enter' || key === 'F2')) {
    const field = target.querySelector<HTMLInputElement | HTMLTextAreaElement>(TEXT_FIELD_SELECTOR)
    if (!field) return
    field.focus()
    field.select()
    event.preventDefault()
  }
}

interface GridFrameProps<T> extends ClientGridProps<T> {
  holdGrid?: boolean
  initialState?: GridState
  onColumnsChanged?: (event: ColumnVisibleEvent<T> | ColumnMovedEvent<T>) => void
}

function GridFrame<T>({
  columnDefs,
  rowData,
  getRowId,
  label,
  onRowActivate,
  interactiveCells = false,
  fullHeaders = false,
  rowClassRules,
  minRows = 1,
  maxRows = Number.POSITIVE_INFINITY,
  columnsPanel,
  onGridReady,
  holdGrid = false,
  initialState,
  onColumnsChanged,
}: GridFrameProps<T>) {
  const { i18n } = useTranslation()
  const { factor } = useUiScale()
  const theme = useMemo(() => buildDataTableTheme(factor), [factor])
  const localeText = i18n.language.startsWith('it') ? AG_GRID_LOCALE_IT : AG_GRID_LOCALE_EN
  const height = estimateGridHeight(Math.min(Math.max(rowData.length, minRows), maxRows), factor)
  const interactive = onRowActivate !== undefined
  const defaultColDef = useMemo<ColDef | undefined>(
    () => (interactiveCells || fullHeaders ? { ...(interactiveCells && INTERACTIVE_COLUMN_DEFAULTS), ...(fullHeaders && FULL_HEADER_DEFAULTS) } : undefined),
    [interactiveCells, fullHeaders],
  )

  function handleCellKeyDown({ data, event }: CellKeyDownEvent<T> | FullWidthCellKeyDownEvent<T>) {
    if (!(event instanceof KeyboardEvent)) return
    if (onRowActivate && data && event.key === 'Enter') onRowActivate(data)
    if (!interactiveCells) return
    if (event.key === ' ' || event.key === 'Enter') pressCellControl(event.target)
    moveBetweenCellAndField(event)
  }

  return (
    <div aria-label={label} className={GRID_FRAME_CLASS} role={label ? 'region' : undefined} style={{ height }}>
      {holdGrid ? null : (
      <AgGridReact<T>
        columnDefs={columnDefs}
        defaultColDef={defaultColDef}
        getRowId={(params: GetRowIdParams<T>) => getRowId(params.data)}
        initialState={initialState}
        localeText={localeText}
        maintainColumnOrder
        onColumnMoved={onColumnsChanged}
        onColumnVisible={onColumnsChanged}
        onGridReady={onGridReady}
        onCellKeyDown={interactive || interactiveCells ? handleCellKeyDown : undefined}
        onRowClicked={interactive ? (event) => event.data && onRowActivate(event.data) : undefined}
        rowClass={interactive ? 'cursor-pointer' : undefined}
        rowClassRules={rowClassRules}
        rowData={rowData}
        sideBar={columnsPanel ? SIDE_BAR : undefined}
        suppressCellFocus={!interactive && !interactiveCells}
        suppressContextMenu
        theme={theme}
      />
      )}
    </div>
  )
}
