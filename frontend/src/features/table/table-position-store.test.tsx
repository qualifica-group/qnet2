import type { ReactNode } from 'react'
import { renderHook } from '@testing-library/react'
import { beforeEach, describe, expect, it } from 'vitest'
import { AuthContext, type AuthContextValue } from '@/features/auth/auth-context'
import type { User } from '@/features/auth/types'
import { useTablePositionStore } from '@/features/table/table-position-store'
import { readTablePageSize, tablePageSizeKey, writeTablePageSize } from '@/features/table/table-page-size-storage'

/**
 * User request 2026-12-01: the page size picked on a list must survive a reload
 * and the next sessions. Sort and page stay in memory only.
 */

const USER_ID = 7
const AUTH = { user: { id: USER_ID } as User, isAuthenticated: true } as AuthContextValue
const SORT = [{ colId: 'name', sort: 'asc' as const }]

function wrapper({ children }: { children: ReactNode }) {
  return <AuthContext.Provider value={AUTH}>{children}</AuthContext.Provider>
}

beforeEach(() => {
  window.localStorage.clear()
})

describe('table page size storage', () => {
  it('keeps one entry per user and domain', () => {
    expect(tablePageSizeKey(1, 'leads')).toBe('table-page-size:1:leads')
    expect(tablePageSizeKey(2, 'leads')).not.toBe(tablePageSizeKey(1, 'leads'))
  })

  it('reads back a written page size and rejects anything that is not a positive integer', () => {
    const key = tablePageSizeKey(1, 'leads')
    expect(readTablePageSize(key)).toBeNull()
    writeTablePageSize(key, 100)
    expect(readTablePageSize(key)).toBe(100)
    window.localStorage.setItem(key, 'abc')
    expect(readTablePageSize(key)).toBeNull()
    window.localStorage.setItem(key, '-5')
    expect(readTablePageSize(key)).toBeNull()
  })
})

describe('useTablePositionStore', () => {
  it('opens a fresh session on the first page at the page size kept in the browser', () => {
    writeTablePageSize(tablePageSizeKey(USER_ID, 'fresh-session'), 100)
    const { result } = renderHook(() => useTablePositionStore({ domain: 'fresh-session' }), { wrapper })

    expect(result.current?.read()).toEqual({ sortModel: [], page: 0, pageSize: 100 })
  })

  it('keeps the picked page size in the browser on every write', () => {
    const { result } = renderHook(() => useTablePositionStore({ domain: 'write' }), { wrapper })
    result.current?.write({ sortModel: SORT, page: 2, pageSize: 50 })

    expect(readTablePageSize(tablePageSizeKey(USER_ID, 'write'))).toBe(50)
    expect(result.current?.read()).toEqual({ sortModel: SORT, page: 2, pageSize: 50 })
  })

  it('shares the page size across scoped tables of the same domain, from the first page', () => {
    const { result: quotesOf1 } = renderHook(() => useTablePositionStore({ domain: 'shared', opportunityId: 1 }), { wrapper })
    const { result: quotesOf2 } = renderHook(() => useTablePositionStore({ domain: 'shared', opportunityId: 2 }), { wrapper })
    quotesOf1.current?.write({ sortModel: SORT, page: 3, pageSize: 25 })
    quotesOf2.current?.write({ sortModel: [], page: 0, pageSize: 100 })

    expect(quotesOf1.current?.read()).toEqual({ sortModel: SORT, page: 0, pageSize: 100 })
  })

  it('keeps nothing without a signed-in user', () => {
    const { result } = renderHook(() => useTablePositionStore({ domain: 'anonymous' }))

    expect(result.current).toBeUndefined()
  })
})
