import { useQuery } from '@tanstack/react-query'
import type { AxiosError } from 'axios'
import { env } from '@/config/env'
import { useAuth } from '@/features/auth/use-auth'
import { fetchExportRunsSummary } from '@/features/exports/api'
import { exportKeys } from '@/features/exports/query-keys'
import type { ExportRunsSummary } from '@/features/exports/types'

/** Poll period while at least one run is being generated: the page and the counter follow it closely. */
export const EXPORT_RUNS_ACTIVE_POLL_MS = 5000

/** Fast while something is in progress, the same slow period as the bell otherwise. */
export function summaryRefetchInterval(summary: ExportRunsSummary | undefined): number {
  return (summary?.processing ?? 0) > 0 ? EXPORT_RUNS_ACTIVE_POLL_MS : env.notificationsPollInterval
}

/**
 * Counters of the actor's runs, shared by the sidebar entry and the "I miei
 * export" page (one query, one cache entry). Keeps polling in the background
 * tab like the bell does, so the counter does not go stale.
 */
export function useExportRunsSummary() {
  const { isAuthenticated } = useAuth()

  return useQuery<ExportRunsSummary, AxiosError>({
    queryKey: exportKeys.runsSummary,
    queryFn: fetchExportRunsSummary,
    enabled: isAuthenticated,
    refetchInterval: (query) => summaryRefetchInterval(query.state.data),
    refetchIntervalInBackground: true,
  })
}
