/** Namespace of every table's browser-persisted page size. */
const STORAGE_PREFIX = 'table-page-size'

/**
 * Per user and per domain: several people can share a browser, and the choice
 * follows the module (the same list embedded in many records keeps one size).
 */
export function tablePageSizeKey(userId: number, domain: string): string {
  return `${STORAGE_PREFIX}:${userId}:${domain}`
}

/** The page size the user last picked on this table, or null when none is kept. */
export function readTablePageSize(key: string | null): number | null {
  if (key === null) {
    return null
  }
  try {
    const pageSize = Number(window.localStorage.getItem(key))
    return Number.isInteger(pageSize) && pageSize > 0 ? pageSize : null
  } catch {
    return null
  }
}

export function writeTablePageSize(key: string | null, pageSize: number): void {
  if (key === null) {
    return
  }
  try {
    window.localStorage.setItem(key, String(pageSize))
  } catch {
    // Storage can be unavailable (private mode, quota): the page size still applies for this session.
  }
}
