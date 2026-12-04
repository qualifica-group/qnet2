import { useCallback, useState } from 'react'
import { REPORT_LAYOUTS, type RequestReportLayout } from '@/features/request-management/report-layout'
import { useRequestModule } from '@/features/request-management/request-module'

/** Tab value of the overview, kept out of the category-key namespace on purpose. */
export const OVERVIEW_TAB = '__overview__'

function readStored(key: string): string | null {
  try {
    return window.localStorage.getItem(key)
  } catch {
    return null
  }
}

/** Remembers a browser preference under `key`; returns the stable setter. */
function useStoredSetter(key: string, setState: (value: string) => void): (value: string) => void {
  return useCallback(
    (value: string) => {
      setState(value)
      try {
        window.localStorage.setItem(key, value)
      } catch {
        // Storage can be unavailable: the choice still applies for this session.
      }
    },
    [key, setState],
  )
}

/**
 * The statistics tab the user last opened, remembered per module (spec 0192
 * D-1). The STORED choice survives a category disappearing from the data —
 * the shown tab falls back to the overview while `categoryKeys` lacks it, and
 * returns once the category is back (e.g. after the filters change again).
 */
export function useRequestDashboardTab(categoryKeys: string[]): {
  tab: string
  setTab: (tab: string) => void
} {
  const { key: moduleKey } = useRequestModule()
  const storageKey = `${moduleKey}.dashboard-tab`
  const [stored, setStored] = useState(() => readStored(storageKey) ?? OVERVIEW_TAB)
  const setTab = useStoredSetter(storageKey, setStored)

  return { tab: categoryKeys.includes(stored) ? stored : OVERVIEW_TAB, setTab }
}

function isReportLayout(value: string | null): value is RequestReportLayout {
  return REPORT_LAYOUTS.some((layout) => layout === value)
}

/** "Per categoria" or "Per persona" (user request 2026-12-04), remembered per module like the tab; categories by default. */
export function useRequestDashboardView(): {
  view: RequestReportLayout
  setView: (view: RequestReportLayout) => void
} {
  const { key: moduleKey } = useRequestModule()
  const storageKey = `${moduleKey}.dashboard-view`
  const [stored, setStored] = useState<string>(() => readStored(storageKey) ?? 'category')
  const setView = useStoredSetter(storageKey, setStored)

  return { view: isReportLayout(stored) ? stored : 'category', setView }
}
