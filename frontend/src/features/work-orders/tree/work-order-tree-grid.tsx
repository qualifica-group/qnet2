import { useMemo } from 'react'
import { useTranslation } from 'react-i18next'
import { AgGridReact, type CustomCellRendererProps } from 'ag-grid-react'
import { ListOrdered } from 'lucide-react'
import type { ColDef, GetDataPath, GridApi, GridReadyEvent } from 'ag-grid-community'
import { AG_GRID_LOCALE_EN, AG_GRID_LOCALE_IT } from '@ag-grid-community/locale'
import { setupAgGrid } from '@/components/data-table/ag-grid-setup'
import { buildDataTableTheme } from '@/components/data-table/data-table-theme'
import { useUiScale } from '@/features/appearance/ui-scale-context'
import { useViewportTableHeight } from '@/features/table/use-viewport-table-height'
import { buildWorkOrderTreeColumns } from '@/features/work-orders/tree/work-order-tree-columns'
import type { WorkOrderTreeRow } from '@/features/work-orders/tree/work-order-tree-rows'
import { treeLevelColorClass, type WorkOrderTreeSortField } from '@/features/work-orders/tree/work-order-tree-settings'
import { Button } from '@/components/ui/button'
import { cn } from '@/lib/utils'

setupAgGrid()

/** Same framed surface as the shared `TableView` block. */
const GRID_FRAME_CLASS = 'min-h-0 w-full overflow-hidden rounded-xl border border-border bg-card shadow-sm'
const NODE_COLUMN_MIN_WIDTH = 320
const NODE_COLUMN_FLEX = 3
const OPEN_COLUMN_WIDTH = 52

/** What the cells reach through the grid `context`. */
interface WorkOrderTreeGridContext {
  onOpenNode: (row: WorkOrderTreeRow) => void
}

const getDataPath: GetDataPath<WorkOrderTreeRow> = (row) => row.path

/** The node cell: the level colour bar, the level and its dimension in small caps, then the node name; the total row in bold. */
function WorkOrderTreeNodeCell({ data }: CustomCellRendererProps<WorkOrderTreeRow>) {
  const { t } = useTranslation()
  if (!data) {
    return null
  }
  if (data.depth < 0) {
    return <span className="font-semibold">{data.label}</span>
  }
  return (
    <span className="flex min-w-0 items-center gap-2">
      <span aria-hidden className={cn('h-4 w-1 shrink-0 rounded-full', treeLevelColorClass(data.depth))} />
      <span className="shrink-0 text-[0.65rem] font-medium tracking-wide text-muted-foreground uppercase">
        {`L${data.depth + 1} · ${t(`workOrders.tree.dimensions.${data.dimension}`)}`}
      </span>
      <span className="truncate">{data.label}</span>
    </span>
  )
}

/** Last column: opens the popup with the commesse of the node (the Totale row: all of them). */
function WorkOrderTreeOpenCell({ data, context }: CustomCellRendererProps<WorkOrderTreeRow, unknown, WorkOrderTreeGridContext>) {
  const { t } = useTranslation()
  if (!data) {
    return null
  }
  return (
    <Button
      type="button"
      variant="ghost"
      size="icon-xs"
      aria-label={`${t('workOrders.tree.openNode')}: ${data.label}`}
      title={t('workOrders.tree.openNode')}
      onClick={() => context.onOpenNode(data)}
    >
      <ListOrdered />
    </Button>
  )
}

const OPEN_COLUMN: ColDef<WorkOrderTreeRow> = {
  colId: 'open',
  headerName: '',
  width: OPEN_COLUMN_WIDTH,
  minWidth: OPEN_COLUMN_WIDTH,
  maxWidth: OPEN_COLUMN_WIDTH,
  sortable: false,
  resizable: false,
  suppressMovable: true,
  cellRenderer: WorkOrderTreeOpenCell,
  getQuickFilterText: () => '',
}

interface WorkOrderTreeGridProps {
  rows: WorkOrderTreeRow[]
  totalRow: WorkOrderTreeRow
  amountsVisible: boolean
  sortField: WorkOrderTreeSortField
  searchText: string
  onOpenNode: (row: WorkOrderTreeRow) => void
  onGridApi: (api: GridApi<WorkOrderTreeRow>) => void
}

/**
 * The Albero grid (spec 0445, D-12): AG Grid tree data over the flat server
 * nodes (`path`), rows virtualized, nodes collapsed on load, the grand total
 * pinned on top. "Cerca nei nodi" is the quick filter on the node names: a
 * matching node keeps its parents in view. The last column opens the node's commesse.
 */
export function WorkOrderTreeGrid({ rows, totalRow, amountsVisible, sortField, searchText, onOpenNode, onGridApi }: WorkOrderTreeGridProps) {
  const { t, i18n } = useTranslation()
  const { factor } = useUiScale()
  const { containerRef, height } = useViewportTableHeight({ enabled: true })

  const theme = useMemo(() => buildDataTableTheme(factor), [factor])
  const localeText = useMemo(() => (i18n.language.startsWith('it') ? AG_GRID_LOCALE_IT : AG_GRID_LOCALE_EN), [i18n.language])
  const columnDefs = useMemo(() => [...buildWorkOrderTreeColumns(t, amountsVisible, sortField), OPEN_COLUMN], [t, amountsVisible, sortField])
  const context = useMemo<WorkOrderTreeGridContext>(() => ({ onOpenNode }), [onOpenNode])
  const autoGroupColumnDef = useMemo<ColDef<WorkOrderTreeRow>>(
    () => ({
      headerName: t('workOrders.tree.columns.node'),
      minWidth: NODE_COLUMN_MIN_WIDTH,
      flex: NODE_COLUMN_FLEX,
      valueGetter: ({ data }) => data?.label ?? '',
      cellRendererParams: { suppressCount: true, innerRenderer: WorkOrderTreeNodeCell },
    }),
    [t],
  )
  const pinnedTopRowData = useMemo(() => [totalRow], [totalRow])

  return (
    <div ref={containerRef} className={GRID_FRAME_CLASS} style={height === null ? undefined : { height }}>
      <AgGridReact<WorkOrderTreeRow>
        treeData
        getDataPath={getDataPath}
        getRowId={({ data }) => data.id}
        rowData={rows}
        pinnedTopRowData={pinnedTopRowData}
        columnDefs={columnDefs}
        autoGroupColumnDef={autoGroupColumnDef}
        groupDefaultExpanded={0}
        quickFilterText={searchText}
        context={context}
        localeText={localeText}
        theme={theme}
        suppressContextMenu
        suppressCellFocus
        onGridReady={(event: GridReadyEvent<WorkOrderTreeRow>) => onGridApi(event.api)}
      />
    </div>
  )
}
