import { useContext, useMemo } from 'react'
import type { GridPosition, GridPositionStore } from '@/components/data-table/grid-position'
import { AuthContext } from '@/features/auth/auth-context'
import type { WorkOrderTypeScope } from '@/features/table/rows-types'
import { tableLocalFiltersKey, type TableLocalFiltersScope } from '@/features/table/table-local-filters-storage'
import { readTablePageSize, tablePageSizeKey, writeTablePageSize } from '@/features/table/table-page-size-storage'

/**
 * Each table's last position (sort, page, page size), kept in memory for the
 * life of the app: leaving the list for a record and coming back restores it,
 * a reload starts afresh on page 1. The page size alone is also kept in the
 * browser, so it survives a reload and the next sessions.
 */
const positions = new Map<string, GridPosition>()

interface TablePositionScope extends Omit<TableLocalFiltersScope, 'userId'> {
  /** Row-set scope to one work order type (spec 0359): each type page keeps its own position. */
  workOrderType?: WorkOrderTypeScope
}

/**
 * The in-memory position, unless the kept page size differs (picked on another
 * instance of the same domain): its page index then no longer applies, so the
 * table opens on the first page at the kept size, sort preserved.
 */
function restoredPosition(position: GridPosition | undefined, pageSize: number | null): GridPosition | null {
  if (pageSize === null || position?.pageSize === pageSize) {
    return position ?? null
  }
  return { sortModel: position?.sortModel ?? [], page: 0, pageSize }
}

/**
 * The position store of one table instance, keyed like its browser-kept
 * filters (user, domain, row-set scope); the page size is kept per user and
 * domain. `undefined` without a signed-in user.
 */
export function useTablePositionStore({ workOrderType, ...scope }: TablePositionScope): GridPositionStore | undefined {
  const userId = useContext(AuthContext)?.user?.id
  const key =
    userId === undefined ? null : `${tableLocalFiltersKey({ userId, ...scope })}:${workOrderType ?? ''}`
  const pageSizeKey = userId === undefined ? null : tablePageSizeKey(userId, scope.domain)

  return useMemo(() => {
    if (key === null) {
      return undefined
    }
    return {
      read: () => restoredPosition(positions.get(key), readTablePageSize(pageSizeKey)),
      write: (position) => {
        positions.set(key, position)
        writeTablePageSize(pageSizeKey, position.pageSize)
      },
    }
  }, [key, pageSizeKey])
}
