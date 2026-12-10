// @vitest-environment jsdom
import { beforeEach, describe, expect, it } from 'vitest'
import {
  clientGridColumnsKey,
  gridStateFromColumns,
  readClientGridColumns,
  storedColumnsFromState,
  writeClientGridColumns,
} from '@/features/table/client-grid-columns-storage'

describe('client grid columns storage', () => {
  beforeEach(() => window.localStorage.clear())

  it('keys the choice per person and per grid', () => {
    expect(clientGridColumnsKey(7, 'models')).not.toBe(clientGridColumnsKey(8, 'models'))
    expect(clientGridColumnsKey(7, 'models')).not.toBe(clientGridColumnsKey(7, 'families'))
  })

  it('keeps order and hidden columns from the grid state, nothing else', () => {
    const stored = storedColumnsFromState([
      { colId: 'b', hide: false, width: 90 },
      { colId: 'a', hide: true },
    ])
    expect(stored).toEqual({ order: ['b', 'a'], hidden: ['a'] })
  })

  it('round-trips through the browser storage', () => {
    const key = clientGridColumnsKey(7, 'models')
    writeClientGridColumns(key, { order: ['b', 'a'], hidden: ['a'] })
    expect(readClientGridColumns(key)).toEqual({ order: ['b', 'a'], hidden: ['a'] })
  })

  it('reads nothing without a key, without a value or from a damaged value', () => {
    expect(readClientGridColumns(null)).toBeNull()
    expect(readClientGridColumns(clientGridColumnsKey(7, 'x'))).toBeNull()
    window.localStorage.setItem(clientGridColumnsKey(7, 'x'), '{"order":"no"}')
    expect(readClientGridColumns(clientGridColumnsKey(7, 'x'))).toBeNull()
  })

  it('turns the stored choice into an initial grid state', () => {
    expect(gridStateFromColumns({ order: ['b', 'a'], hidden: ['a'] })).toEqual({
      columnOrder: { orderedColIds: ['b', 'a'] },
      columnVisibility: { hiddenColIds: ['a'] },
    })
    expect(gridStateFromColumns(null)).toBeUndefined()
  })
})
