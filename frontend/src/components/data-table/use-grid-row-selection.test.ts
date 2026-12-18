// @vitest-environment jsdom
import { beforeEach, describe, expect, it, vi } from 'vitest'
import { act, renderHook } from '@testing-library/react'
import type { GridApi, ModelUpdatedEvent, SelectionChangedEvent } from 'ag-grid-community'
import { toast } from 'sonner'
import { useGridRowSelection } from '@/components/data-table/use-grid-row-selection'
import type { SelectAllDatasource } from '@/components/data-table/data-table-props'
import type { MatchingRows } from '@/features/table/matching-rows'
import type { TableRow } from '@/features/table/types'
import type { TableSelection } from '@/features/table/use-bulk-actions-slot'

/**
 * The header "select all" (user report 2026-12-17): the toolbar gets every row of the query, not
 * the 25 of the page, minus the rows unticked afterwards; a new query reloads it.
 */

vi.mock('sonner', () => ({ toast: { warning: vi.fn(), error: vi.fn() } }))

const rows: TableRow[] = [1, 2, 3, 4].map((id) => ({ id, actions: [], selectable: id !== 4 }))

interface FakeGrid {
  api: GridApi<TableRow>
  state: { selectAll: boolean; toggledNodes: string[] }
  deselectAll: ReturnType<typeof vi.fn>
}

function fakeGrid(): FakeGrid {
  const grid = {
    state: { selectAll: false, toggledNodes: [] as string[] },
    deselectAll: vi.fn(),
  } as FakeGrid
  grid.api = {
    getServerSideSelectionState: () => grid.state,
    getRowNode: (id: string) => ({ data: rows.find((row) => String(row.id) === id) }),
    isDestroyed: () => false,
    deselectAll: grid.deselectAll,
  } as unknown as GridApi<TableRow>
  return grid
}

function fakeDatasource(result: MatchingRows) {
  let signature = 'filters-a'
  const datasource = {
    getRows: vi.fn(),
    matchingRowsSignature: () => signature,
    fetchMatchingRows: vi.fn(async () => result),
  } satisfies SelectAllDatasource
  return { datasource, setSignature: (next: string) => (signature = next) }
}

function renderSelection(datasource: SelectAllDatasource) {
  const published: TableSelection[] = []
  const { result } = renderHook(() =>
    useGridRowSelection({
      datasource,
      onSelectionChanged: (selection) => published.push(selection),
      isRowSelectable: (row) => row.selectable === true,
    }),
  )
  return { handlers: result, published }
}

const selectionEvent = (api: GridApi<TableRow>) => ({ api }) as SelectionChangedEvent<TableRow>
const modelEvent = (api: GridApi<TableRow>) => ({ api }) as ModelUpdatedEvent<TableRow>

beforeEach(() => {
  vi.mocked(toast.warning).mockReset()
  vi.mocked(toast.error).mockReset()
})

describe('useGridRowSelection', () => {
  it('publishes every selectable row of the query, after a loading state', async () => {
    const grid = fakeGrid()
    const { datasource } = fakeDatasource({ status: 'loaded', rows })
    const { handlers, published } = renderSelection(datasource)

    grid.state = { selectAll: true, toggledNodes: [] }
    await act(async () => handlers.current.handleSelectionChanged(selectionEvent(grid.api)))

    expect(published[0]).toEqual({ ids: [], rows: [], loading: true })
    expect(published.at(-1)?.ids).toEqual([1, 2, 3])
    expect(datasource.fetchMatchingRows).toHaveBeenCalledWith(5000)
  })

  it('leaves out a row unticked afterwards without loading again', async () => {
    const grid = fakeGrid()
    const { datasource } = fakeDatasource({ status: 'loaded', rows })
    const { handlers, published } = renderSelection(datasource)
    grid.state = { selectAll: true, toggledNodes: [] }
    await act(async () => handlers.current.handleSelectionChanged(selectionEvent(grid.api)))

    grid.state = { selectAll: true, toggledNodes: ['2'] }
    await act(async () => handlers.current.handleSelectionChanged(selectionEvent(grid.api)))

    expect(published.at(-1)?.ids).toEqual([1, 3])
    expect(datasource.fetchMatchingRows).toHaveBeenCalledTimes(1)
  })

  it('reloads when the query changes, and not otherwise', async () => {
    const grid = fakeGrid()
    const { datasource, setSignature } = fakeDatasource({ status: 'loaded', rows })
    const { handlers } = renderSelection(datasource)
    grid.state = { selectAll: true, toggledNodes: [] }
    await act(async () => handlers.current.handleSelectionChanged(selectionEvent(grid.api)))

    await act(async () => handlers.current.syncSelectAll(modelEvent(grid.api)))
    expect(datasource.fetchMatchingRows).toHaveBeenCalledTimes(1)

    setSignature('filters-b')
    await act(async () => handlers.current.syncSelectAll(modelEvent(grid.api)))
    expect(datasource.fetchMatchingRows).toHaveBeenCalledTimes(2)
  })

  it('deselects with a warning when the query has more rows than the limit', async () => {
    const grid = fakeGrid()
    const { datasource } = fakeDatasource({ status: 'tooMany', total: 7200 })
    const { handlers } = renderSelection(datasource)

    grid.state = { selectAll: true, toggledNodes: [] }
    await act(async () => handlers.current.handleSelectionChanged(selectionEvent(grid.api)))

    expect(toast.warning).toHaveBeenCalledTimes(1)
    expect(grid.deselectAll).toHaveBeenCalledTimes(1)
  })

  it('reads the rows ticked one by one without asking the server', async () => {
    const grid = fakeGrid()
    const { datasource } = fakeDatasource({ status: 'loaded', rows })
    const { handlers, published } = renderSelection(datasource)

    grid.state = { selectAll: false, toggledNodes: ['3', '1'] }
    await act(async () => handlers.current.handleSelectionChanged(selectionEvent(grid.api)))

    expect(published.at(-1)?.ids).toEqual([3, 1])
    expect(datasource.fetchMatchingRows).not.toHaveBeenCalled()
  })
})
