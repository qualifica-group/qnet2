import { useEffect, useRef } from 'react'
import type { ExportRunsSummary } from '@/features/exports/types'
import { useExportRunsSummary } from '@/features/exports/runs/use-export-runs-summary'

/** Whether the grid is out of date: runs in progress (or just finished), or a new file became ready. */
export function shouldRefreshRuns(before: ExportRunsSummary, now: ExportRunsSummary): boolean {
  return now.processing > 0 || before.processing > 0 || now.ready > before.ready
}

/**
 * Keeps the runs grid aligned with the summary poll: the grid reloads on every
 * poll while something is in progress, once more when it finishes, and when a
 * ready count grows. With nothing running there is no refresh at all.
 */
export function useExportRunsAutoRefresh(refreshGrid: () => void): void {
  const { data, dataUpdatedAt } = useExportRunsSummary()
  const previous = useRef<ExportRunsSummary | undefined>(undefined)

  useEffect(() => {
    const before = previous.current
    previous.current = data
    if (data && before && shouldRefreshRuns(before, data)) {
      refreshGrid()
    }
    // dataUpdatedAt: an unchanged summary keeps its reference but a poll tick still has to reload the grid
  }, [data, dataUpdatedAt, refreshGrid])
}
