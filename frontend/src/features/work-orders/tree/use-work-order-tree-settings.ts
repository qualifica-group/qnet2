import { useCallback, useContext, useState } from 'react'
import { AuthContext } from '@/features/auth/auth-context'
import type { WorkOrderTreeDimension } from '@/features/work-orders/tree/work-order-tree-api'
import {
  DEFAULT_WORK_ORDER_TREE_SETTINGS,
  parseWorkOrderTreeSettings,
  type WorkOrderTreeSettings,
  type WorkOrderTreeSortField,
} from '@/features/work-orders/tree/work-order-tree-settings'

const STORAGE_PREFIX = 'work-orders-tree'

function readSettings(key: string | null): WorkOrderTreeSettings {
  try {
    return parseWorkOrderTreeSettings(key === null ? null : window.localStorage.getItem(key))
  } catch {
    return parseWorkOrderTreeSettings(null)
  }
}

function writeSettings(key: string | null, settings: WorkOrderTreeSettings): void {
  if (key === null) {
    return
  }
  try {
    window.localStorage.setItem(key, JSON.stringify(settings))
  } catch {
    // Storage can be unavailable (private mode, quota): the choice still applies for this session.
  }
}

/**
 * The levels and the sort of the Albero (spec 0445, D-13), kept in the browser
 * per user so the page reopens on the last combination.
 */
export function useWorkOrderTreeSettings() {
  const userId = useContext(AuthContext)?.user?.id
  const key = userId === undefined ? null : `${STORAGE_PREFIX}:${userId}`
  const [settings, setSettings] = useState<WorkOrderTreeSettings>(() => readSettings(key))

  const update = useCallback(
    (next: WorkOrderTreeSettings) => {
      setSettings(next)
      writeSettings(key, next)
    },
    [key],
  )

  const setLevels = useCallback(
    (levels: WorkOrderTreeDimension[]) => update({ ...settings, levels }),
    [settings, update],
  )
  const setSortField = useCallback(
    (sortField: WorkOrderTreeSortField) => update({ ...settings, sortField }),
    [settings, update],
  )

  const reset = useCallback(() => update(DEFAULT_WORK_ORDER_TREE_SETTINGS), [update])

  return { settings, setLevels, setSortField, reset }
}
