import { fetchTableRows } from '@/features/table/api'
import type { TableRow, TableRowsPayload } from '@/features/table/types'

/** The most rows the header "select all" takes in (user decision 2026-12-17): beyond it the filters must narrow. */
export const SELECT_ALL_MAX_ROWS = 5000

/** Rows per request: the server's default block cap (`BaseApiController::MAX_LIMIT`), valid for every domain. */
const MATCHING_ROWS_BLOCK_SIZE = 100

/** Requests in flight at once, so a large selection loads quickly without flooding the server. */
const MATCHING_ROWS_CONCURRENCY = 4

/** The grid's current query, flat and without the block range: what "select all" covers. */
export type MatchingRowsQuery = Omit<TableRowsPayload, 'startRow' | 'endRow' | 'knownTotal'>

export type MatchingRows =
  | { status: 'loaded'; rows: TableRow[] }
  | { status: 'tooMany'; total: number }

/**
 * Every row the query matches, in the grid's order, loaded block by block through the same
 * `POST /tables/{domain}/rows` the grid uses. The first block counts the rows; past `limit`
 * nothing else is loaded.
 */
export async function fetchMatchingRows(domain: string, query: MatchingRowsQuery, limit: number): Promise<MatchingRows> {
  // Step 1: the first block, which also counts the matching rows
  const first = await fetchTableRows(domain, { ...query, startRow: 0, endRow: MATCHING_ROWS_BLOCK_SIZE })
  const total = first.pagination.total
  if (total > limit) {
    return { status: 'tooMany', total }
  }

  // Step 2: the other blocks, a few at a time, reusing the count
  const starts: number[] = []
  for (let start = MATCHING_ROWS_BLOCK_SIZE; start < total; start += MATCHING_ROWS_BLOCK_SIZE) {
    starts.push(start)
  }
  const blocks = await mapWithConcurrency(starts, MATCHING_ROWS_CONCURRENCY, async (startRow) => {
    const response = await fetchTableRows(domain, {
      ...query,
      startRow,
      endRow: startRow + MATCHING_ROWS_BLOCK_SIZE,
      knownTotal: total,
    })
    return response.items
  })

  return { status: 'loaded', rows: [first.items, ...blocks].flat() }
}

/** Runs `task` on every item with at most `concurrency` in flight; results keep the items' order. */
async function mapWithConcurrency<T, R>(items: T[], concurrency: number, task: (item: T) => Promise<R>): Promise<R[]> {
  const results: R[] = new Array<R>(items.length)
  let next = 0
  const worker = async (): Promise<void> => {
    while (next < items.length) {
      const index = next++
      results[index] = await task(items[index])
    }
  }
  await Promise.all(Array.from({ length: Math.min(concurrency, items.length) }, worker))
  return results
}
