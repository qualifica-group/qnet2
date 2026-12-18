// @vitest-environment jsdom
import { describe, expect, it, vi } from 'vitest'
import { renderHook } from '@testing-library/react'
import type { ExportRunsSummary } from '@/features/exports/types'
import { useExportRunsAutoRefresh } from '@/features/exports/runs/use-export-runs-auto-refresh'

const state = vi.hoisted(() => ({ data: undefined as ExportRunsSummary | undefined, dataUpdatedAt: 0 }))
vi.mock('@/features/exports/runs/use-export-runs-summary', () => ({
  useExportRunsSummary: () => state,
}))

function tick(data: ExportRunsSummary | undefined, dataUpdatedAt: number) {
  state.data = data
  state.dataUpdatedAt = dataUpdatedAt
}

describe('useExportRunsAutoRefresh', () => {
  it('refreshes on every poll tick while processing, then once more when it ends, and never when idle', () => {
    const refresh = vi.fn()
    tick({ processing: 1, ready: 0 }, 1)
    const { rerender } = renderHook(() => useExportRunsAutoRefresh(refresh))
    expect(refresh).not.toHaveBeenCalled()

    tick({ processing: 1, ready: 0 }, 2)
    rerender()
    expect(refresh).toHaveBeenCalledTimes(1)

    tick({ processing: 0, ready: 1 }, 3)
    rerender()
    expect(refresh).toHaveBeenCalledTimes(2)

    tick({ processing: 0, ready: 1 }, 4)
    rerender()
    expect(refresh).toHaveBeenCalledTimes(2)
  })
})
