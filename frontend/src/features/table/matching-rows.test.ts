import type { IServerSideGetRowsParams } from 'ag-grid-community'
import { beforeEach, describe, expect, it, vi } from 'vitest'
import { fetchTableRows } from '@/features/table/api'
import { fetchMatchingRows } from '@/features/table/matching-rows'
import { createSsrmDatasource } from '@/features/table/ssrm-datasource'
import type { TableRow, TableRowsPayload, TableRowsResponse } from '@/features/table/types'

/** The rows behind the header "select all" (user report 2026-12-17: it took only the 25 rows of the page). */

vi.mock('@/features/table/api', () => ({
  fetchTableRows: vi.fn(),
}))

const fetchRowsMock = vi.mocked(fetchTableRows)

/** A server holding `total` rows with ids 1..total, answering any block range. */
function serveRows(total: number): void {
  fetchRowsMock.mockImplementation(async (_domain: string, payload: TableRowsPayload): Promise<TableRowsResponse> => {
    const end = Math.min(payload.endRow, total)
    const items: TableRow[] = []
    for (let id = payload.startRow + 1; id <= end; id++) {
      items.push({ id, actions: [] })
    }
    return { items, export_link: null, pagination: { total, offset: payload.startRow, limit: 100, total_pages: 1 } }
  })
}

function rootParams(request: Partial<IServerSideGetRowsParams<TableRow>['request']>): IServerSideGetRowsParams<TableRow> {
  return {
    request: {
      startRow: 0,
      endRow: 25,
      rowGroupCols: [],
      valueCols: [],
      pivotCols: [],
      pivotMode: false,
      groupKeys: [],
      filterModel: null,
      sortModel: [],
      ...request,
    },
    success: vi.fn(),
    fail: vi.fn(),
  } as unknown as IServerSideGetRowsParams<TableRow>
}

beforeEach(() => {
  fetchRowsMock.mockReset()
})

describe('fetchMatchingRows', () => {
  it('loads every row of the query block by block, in order, counting only once', async () => {
    serveRows(250)

    const result = await fetchMatchingRows('work-orders', { sortModel: [], filterModel: { status: 'x' } }, 5000)

    expect(result.status).toBe('loaded')
    expect(result.status === 'loaded' ? result.rows.map((row) => row.id) : []).toEqual(
      Array.from({ length: 250 }, (_, index) => index + 1),
    )
    const calls = fetchRowsMock.mock.calls.map(([, payload]) => payload)
    expect(calls.map((payload) => [payload.startRow, payload.endRow])).toEqual([[0, 100], [100, 200], [200, 300]])
    expect(calls[0].knownTotal).toBeUndefined()
    expect(calls.slice(1).every((payload) => payload.knownTotal === 250)).toBe(true)
    expect(calls.every((payload) => payload.filterModel.status === 'x')).toBe(true)
  })

  it('stops after the count when the rows are more than the limit', async () => {
    serveRows(6000)

    const result = await fetchMatchingRows('work-orders', { sortModel: [], filterModel: {} }, 5000)

    expect(result).toEqual({ status: 'tooMany', total: 6000 })
    expect(fetchRowsMock).toHaveBeenCalledTimes(1)
  })
})

describe('the datasource query behind "select all"', () => {
  it('has none before the grid loads', () => {
    expect(createSsrmDatasource('work-orders').matchingRowsSignature()).toBeNull()
  })

  it('follows the filters and the search, not the sort', async () => {
    serveRows(10)
    let search = 'rossi'
    const datasource = createSsrmDatasource('work-orders', { getSearch: () => search })

    await datasource.getRows(rootParams({ sortModel: [{ colId: 'code', sort: 'asc' }] }))
    const first = datasource.matchingRowsSignature()
    await datasource.getRows(rootParams({ sortModel: [{ colId: 'code', sort: 'desc' }] }))
    expect(datasource.matchingRowsSignature()).toBe(first)

    search = 'bianchi'
    await datasource.getRows(rootParams({}))
    expect(datasource.matchingRowsSignature()).not.toBe(first)
  })

  it('loads the rows with the grid query, flat even when the grid groups them', async () => {
    serveRows(3)
    const datasource = createSsrmDatasource('invoice-installments', {
      productCategoryId: 7,
      rowGrouping: { maxDepth: 2, aggColumnIds: [] },
    })
    await datasource.getRows(rootParams({ rowGroupCols: [{ id: 'status', displayName: 'Status', field: 'status' }] }))
    fetchRowsMock.mockClear()

    const result = await datasource.fetchMatchingRows(5000)

    expect(result).toEqual({ status: 'loaded', rows: [1, 2, 3].map((id) => ({ id, actions: [] })) })
    const [, payload] = fetchRowsMock.mock.calls[0]
    expect(payload.productCategoryId).toBe(7)
    expect(payload.rowGroupCols).toBeUndefined()
    expect(payload.groupKeys).toBeUndefined()
  })
})
