import { createContext, useContext, useEffect } from 'react'
import type { AiSettingsSectionKey } from '@/features/ai-assistant-settings/types'

export interface DirtySections {
  dirty: ReadonlySet<AiSettingsSectionKey>
  report: (section: AiSettingsSectionKey, isDirty: boolean) => void
}

const NONE: DirtySections = { dirty: new Set(), report: () => undefined }

export const DirtySectionsContext = createContext<DirtySections>(NONE)

export function useDirtySections() {
  return useContext(DirtySectionsContext).dirty
}

/** A section form reports whether it has unsaved changes; it stops reporting when it unmounts. */
export function useReportDirty(section: AiSettingsSectionKey, isDirty: boolean) {
  const { report } = useContext(DirtySectionsContext)

  useEffect(() => {
    report(section, isDirty)
    return () => report(section, false)
  }, [report, section, isDirty])
}
