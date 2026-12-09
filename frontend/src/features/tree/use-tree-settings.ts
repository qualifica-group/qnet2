import { useCallback, useContext, useState } from 'react'
import { AuthContext } from '@/features/auth/auth-context'
import type { TreeDimension } from '@/features/tree/tree-api'
import type { TreeModule, TreeSettings } from '@/features/tree/tree-config'
import { parseTreeSettings } from '@/features/tree/tree-settings'

function readSettings(key: string | null, module: TreeModule): TreeSettings {
  try {
    return parseTreeSettings(key === null ? null : window.localStorage.getItem(key), module)
  } catch {
    return module.defaultSettings
  }
}

function writeSettings(key: string | null, settings: TreeSettings): void {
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
 * The levels and the sort of the "Albero" (specs 0445 D-13, 0447 D-7), kept in
 * the browser per user and module so the page reopens on the last combination.
 */
export function useTreeSettings(module: TreeModule) {
  const userId = useContext(AuthContext)?.user?.id
  const key = userId === undefined ? null : `${module.domain}-tree:${userId}`
  const [settings, setSettings] = useState<TreeSettings>(() => readSettings(key, module))

  const update = useCallback(
    (next: TreeSettings) => {
      setSettings(next)
      writeSettings(key, next)
    },
    [key],
  )

  const setLevels = useCallback((levels: TreeDimension[]) => update({ ...settings, levels }), [settings, update])
  const setSortField = useCallback((sortField: string) => update({ ...settings, sortField }), [settings, update])
  const reset = useCallback(() => update(module.defaultSettings), [module.defaultSettings, update])

  return { settings, setLevels, setSortField, reset }
}
