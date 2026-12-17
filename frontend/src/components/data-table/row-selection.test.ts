import { describe, expect, it } from 'vitest'
import type { GridApi, IRowNode } from 'ag-grid-community'
import {
  buildRowSelectionOptions,
  collectSelectedRows,
  isSelectAllOn,
  rowsWithoutExcluded,
} from '@/components/data-table/row-selection'
import type { TableRow } from '@/features/table/types'

/**
 * `buildRowSelectionOptions` (spec 0048 AC-040) is exported as a pure
 * function precisely so its branching is testable without mounting
 * `AgGridReact` — see `data-table.tsx`'s `rowSelection` `useMemo`.
 */

function node(data: TableRow | undefined): IRowNode<TableRow> {
  return { data } as IRowNode<TableRow>
}

describe('buildRowSelectionOptions', () => {
  it('omits isRowSelectable when no predicate is supplied (every row stays selectable)', () => {
    const options = buildRowSelectionOptions()
    expect(options.isRowSelectable).toBeUndefined()
    expect(options.mode).toBe('multiRow')
  })

  it('wraps the row-data predicate into a node-based isRowSelectable', () => {
    const options = buildRowSelectionOptions((row) => row.lead_status === 'not_associated')

    expect(
      options.isRowSelectable?.(node({ id: 1, actions: [], lead_status: 'not_associated' })),
    ).toBe(true)
    expect(options.isRowSelectable?.(node({ id: 2, actions: [], lead_status: 'associated' }))).toBe(
      false,
    )
    expect(
      options.isRowSelectable?.(node({ id: 3, actions: [], lead_status: 'converted_to_opportunity' })),
    ).toBe(false)
  })

  it('treats a loading row (no data yet) as never selectable', () => {
    const options = buildRowSelectionOptions(() => true)
    expect(options.isRowSelectable?.(node(undefined))).toBe(false)
  })

  it('selects every row of the query from the header, the only select-all the SSRM supports', () => {
    expect(buildRowSelectionOptions().selectAll).toBe('all')
  })

  it('keeps the base config (multi-row checkboxes, header select-all) unchanged', () => {
    const base = buildRowSelectionOptions()
    const scoped = buildRowSelectionOptions(() => true)
    expect(scoped.checkboxes).toBe(base.checkboxes)
    expect(scoped.headerCheckbox).toBe(base.headerCheckbox)
    expect(scoped.selectAll).toBe(base.selectAll)
  })
})

interface FakeNode {
  id: string
  data: TableRow
}

/** A grid with the given loaded nodes and SSRM selection state. */
function fakeApi(loaded: FakeNode[], state: unknown): GridApi<TableRow> {
  return {
    getServerSideSelectionState: () => state,
    getRowNode: (id: string) => loaded.find((node) => node.id === id),
  } as unknown as GridApi<TableRow>
}

const rowA: TableRow = { id: 1, actions: [], title: 'A' }
const rowB: TableRow = { id: 2, actions: [], title: 'B' }

describe('collectSelectedRows', () => {
  it('keeps a row selected before a search that no longer loads it', () => {
    const known = new Map([['1', rowA]])
    const api = fakeApi([{ id: '2', data: rowB }], { selectAll: false, toggledNodes: ['1', '2'] })

    expect([...collectSelectedRows(api, known).values()]).toEqual([rowA, rowB])
  })

  it('drops a row the grid no longer holds as selected', () => {
    const known = new Map([['1', rowA], ['2', rowB]])
    const api = fakeApi([{ id: '2', data: rowB }], { selectAll: false, toggledNodes: ['1'] })

    expect([...collectSelectedRows(api, known).values()]).toEqual([rowA])
  })

  it('empties on deselect all, loaded or not', () => {
    const known = new Map([['1', rowA]])
    const api = fakeApi([{ id: '2', data: rowB }], { selectAll: false, toggledNodes: [] })

    expect(collectSelectedRows(api, known).size).toBe(0)
  })

})

describe('header select-all', () => {
  it('is on only while the selection state carries the flag', () => {
    expect(isSelectAllOn(fakeApi([], { selectAll: true, toggledNodes: [] }))).toBe(true)
    expect(isSelectAllOn(fakeApi([], { selectAll: false, toggledNodes: ['1'] }))).toBe(false)
    expect(isSelectAllOn(fakeApi([], null))).toBe(false)
  })

  it('leaves out the rows unticked after it', () => {
    const api = fakeApi([], { selectAll: true, toggledNodes: ['1'] })

    expect(rowsWithoutExcluded(api, [rowA, rowB])).toEqual([rowB])
  })
})
