import { useEffect, useRef } from 'react'
import { useQuery, useQueryClient } from '@tanstack/react-query'
import { useTranslation } from 'react-i18next'
import { downloadExportRun, fetchExportRun } from '@/features/exports/api'
import type { ExportOutcome } from '@/features/exports/export-feedback-context'
import { exportKeys } from '@/features/exports/query-keys'

/** How often the open "Esporta dati" sheet asks whether its background run is done. */
const WAIT_POLL_MS = 3000

/**
 * While the sheet stays open on a background run (spec 0465), follows that run
 * until it ends: a completed one is downloaded as for a small export, a failed
 * one says why. Closing the sheet (`exportRunId` null) stops it: the
 * notification and "I miei export" take over.
 */
export function useWaitForExportRun(exportRunId: number | null, onFinished: (outcome: ExportOutcome) => void) {
  const { t } = useTranslation()
  const queryClient = useQueryClient()
  const handledRunId = useRef<number | null>(null)

  const { data: exportRun } = useQuery({
    queryKey: exportKeys.run(exportRunId ?? 0),
    queryFn: () => fetchExportRun(exportRunId as number),
    enabled: exportRunId !== null,
    refetchInterval: (query) => (query.state.data?.status === 'processing' ? WAIT_POLL_MS : false),
    gcTime: 0,
  })

  // Syncs with the server-side run: reacts once to its end, never to a run the sheet no longer shows.
  useEffect(() => {
    if (!exportRun || exportRun.id !== exportRunId || exportRun.status === 'processing') return
    if (handledRunId.current === exportRun.id) return
    handledRunId.current = exportRun.id

    void queryClient.invalidateQueries({ queryKey: exportKeys.runsSummary })
    if (exportRun.status !== 'completed') {
      onFinished({ phase: 'failed', message: exportRun.error_message ?? t('exports.errors.jobFailed') })
      return
    }
    downloadExportRun(exportRun).then(
      () => onFinished({ phase: 'downloaded', exportRun }),
      () => onFinished({ phase: 'failed', message: t('exports.errors.generic') }),
    )
  }, [exportRun, exportRunId, onFinished, queryClient, t])
}
