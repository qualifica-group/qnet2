import { describe, expect, it } from 'vitest'
import { env } from '@/config/env'
import { EXPORT_RUNS_ACTIVE_POLL_MS, summaryRefetchInterval } from '@/features/exports/runs/use-export-runs-summary'
import { shouldRefreshRuns } from '@/features/exports/runs/use-export-runs-auto-refresh'

describe('summaryRefetchInterval', () => {
  it('polls every 5 s while a run is being generated', () => {
    expect(summaryRefetchInterval({ processing: 2, ready: 0 })).toBe(EXPORT_RUNS_ACTIVE_POLL_MS)
  })

  it('falls back to the slow bell period when nothing is running, or before the first answer', () => {
    expect(summaryRefetchInterval({ processing: 0, ready: 4 })).toBe(env.notificationsPollInterval)
    expect(summaryRefetchInterval(undefined)).toBe(env.notificationsPollInterval)
  })
})

describe('shouldRefreshRuns', () => {
  it('refreshes while running, when a run just finished, and when a ready count grows', () => {
    expect(shouldRefreshRuns({ processing: 1, ready: 0 }, { processing: 1, ready: 0 })).toBe(true)
    expect(shouldRefreshRuns({ processing: 1, ready: 0 }, { processing: 0, ready: 1 })).toBe(true)
    expect(shouldRefreshRuns({ processing: 0, ready: 1 }, { processing: 0, ready: 2 })).toBe(true)
  })

  it('does not refresh when idle and nothing new is ready', () => {
    expect(shouldRefreshRuns({ processing: 0, ready: 2 }, { processing: 0, ready: 2 })).toBe(false)
    expect(shouldRefreshRuns({ processing: 0, ready: 2 }, { processing: 0, ready: 1 })).toBe(false)
  })
})
