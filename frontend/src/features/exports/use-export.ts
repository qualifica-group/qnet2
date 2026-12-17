import { useCallback, useMemo, useState } from 'react'
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { useTranslation } from 'react-i18next'
import type { TFunction } from 'i18next'
import axios from 'axios'
import { createExport, downloadExport, getExportRun } from '@/features/exports/api'
import { exportKeys } from '@/features/exports/query-keys'
import i18n from '@/i18n'
import { forbiddenMessage } from '@/lib/forbidden-message'
import type { CreateExportPayload, ExportRun, ExportStatus } from '@/features/exports/types'

/** Interval (ms) between polls while the run is still processing. */
const POLL_INTERVAL_MS = 1500

/** Statuses that still require polling; any other status is terminal. */
const POLLING_STATUSES: ReadonlySet<ExportStatus> = new Set(['processing'])

/**
 * Where a run is read and downloaded from: the table's own `/exports/{domain}`, or the endpoints
 * of a report generated the same way (e.g. a Formalab workbook, user request 2026-12-17).
 */
export interface ExportRunSource {
  /** Query-key segment of its runs: the table domain, or the report's own key. */
  key: string
  getRun: (exportRunId: number) => Promise<ExportRun>
  download: (exportRun: ExportRun) => Promise<void>
}

/** A report started from the export menu instead of the export form: how to start it and follow its run. */
export interface ExternalExport {
  source: ExportRunSource
  start: () => Promise<ExportRun>
}

/**
 * Maps a failed request onto a localized message (status-only, mirroring the
 * `resolveImportErrorMessage` convention in `features/imports/use-import.ts`):
 * no server message parsing, just the well-known statuses this contract can
 * return (403/422/429); a 403 carries the server's specific reason.
 */
export function resolveExportErrorMessage(error: unknown, t: TFunction): string {
  const status = axios.isAxiosError(error) ? error.response?.status : undefined
  const forbidden = forbiddenMessage(error, i18n)
  if (forbidden) return forbidden
  if (status === 422) return t('exports.errors.validation')
  if (status === 429) return t('exports.errors.rateLimited')
  return t('exports.errors.generic')
}

/** A report's own refusal (e.g. "none of the selected work orders has a statement") says more than the generic one. */
function serverMessage(error: unknown): string | null {
  const message: unknown = axios.isAxiosError(error) ? error.response?.data?.message : undefined
  return typeof message === 'string' && message !== '' ? message : null
}

interface UseExportArgs {
  /** Resource key selecting the backend `TableDefinition` (route segment). */
  domain: string
}

interface TrackedRun {
  id: number
  source: ExportRunSource
}

/**
 * Orchestrates the export flow: create (from the form, or an external report)
 * → poll while `processing` → terminal (`completed`/`failed`) → download. All
 * business logic lives here; `ExportDialog`/`ExportProgress` only render from
 * the returned state.
 */
export function useExport({ domain }: UseExportArgs) {
  const { t } = useTranslation()
  const queryClient = useQueryClient()
  const [tracked, setTracked] = useState<TrackedRun | null>(null)
  // True from an external start on: the dialog skips the form and waits for the run.
  const [isExternal, setIsExternal] = useState(false)

  const tableSource = useMemo<ExportRunSource>(
    () => ({
      key: domain,
      getRun: (exportRunId) => getExportRun(domain, exportRunId),
      download: (exportRun) => downloadExport(domain, exportRun.id),
    }),
    [domain],
  )

  const createMutation = useMutation({
    mutationFn: ({ start }: { start: () => Promise<ExportRun>; source: ExportRunSource }) => start(),
    onSuccess: (exportRun, { source }) => {
      setTracked({ id: exportRun.id, source })
      queryClient.setQueryData<ExportRun>(exportKeys.run(source.key, exportRun.id), exportRun)
    },
  })

  const runQuery = useQuery({
    queryKey: tracked ? exportKeys.run(tracked.source.key, tracked.id) : exportKeys.domain(domain),
    queryFn: () => (tracked as TrackedRun).source.getRun((tracked as TrackedRun).id),
    enabled: tracked !== null,
    // Re-evaluated on every query update (including the `setQueryData` call
    // above), so creating the run starts polling without a separate effect.
    refetchInterval: (query) => {
      const status = query.state.data?.status
      return status && POLLING_STATUSES.has(status) ? POLL_INTERVAL_MS : false
    },
  })
  const exportRun = tracked ? runQuery.data : undefined

  const downloadMutation = useMutation({
    mutationFn: () => (tracked as TrackedRun).source.download(exportRun as ExportRun),
  })

  const create = useCallback(
    (payload: CreateExportPayload) => createMutation.mutate({ start: () => createExport(domain, payload), source: tableSource }),
    [createMutation, domain, tableSource],
  )

  const startExternal = useCallback(
    ({ source, start }: ExternalExport) => {
      setTracked(null)
      downloadMutation.reset()
      setIsExternal(true)
      createMutation.mutate({ start, source })
    },
    [createMutation, downloadMutation],
  )

  /** Clears the run and both mutation states, e.g. when the dialog closes. */
  const reset = useCallback(() => {
    setTracked(null)
    setIsExternal(false)
    createMutation.reset()
    downloadMutation.reset()
  }, [createMutation, downloadMutation])

  const createError = createMutation.isError
    ? ((isExternal ? serverMessage(createMutation.error) : null) ?? resolveExportErrorMessage(createMutation.error, t))
    : null

  return {
    exportRun,
    isExternal,
    create,
    startExternal,
    isCreating: createMutation.isPending,
    createError,
    download: () => downloadMutation.mutate(),
    isDownloading: downloadMutation.isPending,
    downloadError: downloadMutation.isError
      ? resolveExportErrorMessage(downloadMutation.error, t)
      : null,
    reset,
  }
}

export type ExportState = ReturnType<typeof useExport>
