import type { ColumnState, GridState } from 'ag-grid-community'

/** Namespace of every simple grid's browser-kept column choice. */
const STORAGE_PREFIX = 'client-grid-columns'

/** What a person chose on one grid: the display order and which columns are hidden. */
export interface StoredColumns {
  order: string[]
  hidden: string[]
}

/** Per person and per grid: several people can share a browser, and each grid keeps its own choice. */
export function clientGridColumnsKey(userId: number, gridKey: string): string {
  return `${STORAGE_PREFIX}:${userId}:${gridKey}`
}

const isIdList = (value: unknown): value is string[] =>
  Array.isArray(value) && value.every((item) => typeof item === 'string')

export function readClientGridColumns(key: string | null): StoredColumns | null {
  if (key === null) {
    return null
  }
  try {
    const parsed: unknown = JSON.parse(window.localStorage.getItem(key) ?? 'null')
    if (typeof parsed === 'object' && parsed !== null) {
      const { order, hidden } = parsed as Record<string, unknown>
      return isIdList(order) && isIdList(hidden) ? { order, hidden } : null
    }
  } catch {
    // Unreadable or unavailable storage: the grid opens on its defaults.
  }
  return null
}

export function writeClientGridColumns(key: string | null, columns: StoredColumns): void {
  if (key === null) {
    return
  }
  try {
    window.localStorage.setItem(key, JSON.stringify(columns))
  } catch {
    // Storage can be unavailable (private mode, quota): the choice still applies for this session.
  }
}

export function storedColumnsFromState(state: ColumnState[]): StoredColumns {
  return {
    order: state.map((column) => column.colId),
    hidden: state.filter((column) => column.hide).map((column) => column.colId),
  }
}

/** The initial state that replays a stored choice at grid creation; the grid keeps its defaults without one. */
export function gridStateFromColumns(columns: StoredColumns | null): GridState | undefined {
  return columns
    ? {
        columnOrder: { orderedColIds: columns.order },
        columnVisibility: { hiddenColIds: columns.hidden },
      }
    : undefined
}
