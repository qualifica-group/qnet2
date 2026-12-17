import { useCallback, useState } from 'react'
import { useExport, type ExternalExport } from '@/features/exports/use-export'

/**
 * A table's export sheet: open state and flow. The export menu opens it on the form, or starts a
 * report of its own and opens it on that report's progress (user request 2026-12-17).
 */
export function useTableExport(domain: string) {
  const exportState = useExport({ domain })
  const { startExternal } = exportState
  const [open, setOpen] = useState(false)

  const startExport = useCallback(
    (external: ExternalExport) => {
      startExternal(external)
      setOpen(true)
    },
    [startExternal],
  )

  return { exportState, open, setOpen, startExport }
}
