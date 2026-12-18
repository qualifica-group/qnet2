import type { GridApi, IRowNode, RowSelectionOptions } from 'ag-grid-community'
import type { TableRow } from '@/features/table/types'

/**
 * Row-selection config shared by every domain that opts in (`enableSelection`).
 * Multi-row checkboxes with a header "select all" over every row of the query:
 * the SSRM supports no other mode (`'currentPage'` is client-side only, AG Grid
 * warning 195, and behaved as this one while the toolbar counted the loaded page).
 * `useGridRowSelection` loads those rows, so the bulk actions still get explicit ids.
 */
const ROW_SELECTION = {
  mode: 'multiRow',
  checkboxes: true,
  headerCheckbox: true,
  selectAll: 'all',
} satisfies RowSelectionOptions<TableRow>

/**
 * Builds the grid's row-selection config, optionally wrapping a domain's
 * row-data predicate into AG Grid's node-based `isRowSelectable` (generic,
 * opt-in capability: a domain can make some rows non-selectable). A loading
 * row has no `data` yet and is never selectable. Omitted `isRowSelectable`
 * returns the base config unchanged — every row stays selectable (the default
 * for every current domain). Exported (pure, no grid instance needed) so its
 * branching is unit-testable without mounting `AgGridReact`.
 */
export function buildRowSelectionOptions(
  isRowSelectable?: (row: TableRow) => boolean,
): typeof ROW_SELECTION & { isRowSelectable?: (node: IRowNode<TableRow>) => boolean } {
  if (!isRowSelectable) {
    return ROW_SELECTION
  }
  return {
    ...ROW_SELECTION,
    isRowSelectable: (node: IRowNode<TableRow>) => Boolean(node.data && isRowSelectable(node.data)),
  }
}

/** The SSRM selection as a flag plus the rows toggled against it; null when the grid holds none. */
function readSelectionState(api: GridApi<TableRow>): { selectAll: boolean; toggledNodes: string[] } | null {
  const state = api.getServerSideSelectionState()
  return state && 'selectAll' in state ? { selectAll: state.selectAll, toggledNodes: state.toggledNodes } : null
}

/** Whether the header "select all" is on: every row of the query, but the ones unticked since. */
export function isSelectAllOn(api: GridApi<TableRow>): boolean {
  return readSelectionState(api)?.selectAll === true
}

/** The rows of a "select all" without the ones unticked afterwards. */
export function rowsWithoutExcluded(api: GridApi<TableRow>, rows: readonly TableRow[]): TableRow[] {
  const excluded = new Set(readSelectionState(api)?.toggledNodes ?? [])
  return rows.filter((row) => !excluded.has(String(row.id)))
}

/**
 * The rows ticked one by one, keyed by node id, in selection order. The SSRM keeps a row's selection
 * by id across a search or a filter change, but only the loaded nodes carry data: `known` (the previous
 * result) supplies the rows picked before the filter changed, which reading the loaded nodes alone
 * dropped from the count (user report 2026-12-16, Commesse).
 */
export function collectSelectedRows(api: GridApi<TableRow>, known: ReadonlyMap<string, TableRow>): Map<string, TableRow> {
  const selected = new Map<string, TableRow>()
  for (const id of readSelectionState(api)?.toggledNodes ?? []) {
    const row = api.getRowNode(id)?.data ?? known.get(id)
    if (row) {
      selected.set(id, row)
    }
  }
  return selected
}
