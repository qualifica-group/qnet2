import { useCallback, useMemo, useState, type ReactNode } from 'react'
import { DirtySectionsContext } from '@/features/ai-assistant-settings/sections/use-dirty-sections'
import type { AiSettingsSectionKey } from '@/features/ai-assistant-settings/types'

/** Lets a section know that another one has unsaved changes (the service change must warn about unsaved models). */
export function DirtySectionsProvider({ children }: { children: ReactNode }) {
  const [dirty, setDirty] = useState<ReadonlySet<AiSettingsSectionKey>>(new Set())
  const report = useCallback((section: AiSettingsSectionKey, isDirty: boolean) => {
    setDirty((current) => {
      if (current.has(section) === isDirty) return current
      const next = new Set(current)
      if (isDirty) next.add(section)
      else next.delete(section)
      return next
    })
  }, [])
  const value = useMemo(() => ({ dirty, report }), [dirty, report])

  return <DirtySectionsContext.Provider value={value}>{children}</DirtySectionsContext.Provider>
}
