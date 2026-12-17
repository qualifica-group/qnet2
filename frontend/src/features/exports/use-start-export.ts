import { useCallback } from 'react'
import { useMutation, useQueryClient } from '@tanstack/react-query'
import { useTranslation } from 'react-i18next'
import { useNavigate } from 'react-router-dom'
import { toast } from 'sonner'
import type { TFunction, i18n as I18nInstance } from 'i18next'
import { downloadExportRun } from '@/features/exports/api'
import { exportKeys } from '@/features/exports/query-keys'
import type { ExportRun } from '@/features/exports/types'
import { readErrorMessage } from '@/lib/download'
import { forbiddenMessage } from '@/lib/forbidden-message'

/** Route of "I miei export", where a background run is found once ready. */
const MY_EXPORTS_PATH = '/exports'

/** A refused start says why in its own words (403 reason, 422 or business message); anything else is generic. */
async function resolveStartErrorMessage(error: unknown, t: TFunction, i18n: I18nInstance): Promise<string> {
  return (
    forbiddenMessage(error, i18n) ?? (await readErrorMessage(error)) ?? t('exports.errors.generic')
  )
}

/**
 * The one way every export starts (spec 0465 D-7). `begin` posts to the
 * function's own start endpoint and returns the run: a completed run (sync)
 * downloads at once, a processing one (async) tells the user it continues in
 * the background, a failed one shows its message. No polling: the run page
 * and the notification take over. Callbacks sit in the mutation options so
 * they still fire when the menu item that started the export unmounts.
 */
export function useStartExport() {
  const { t, i18n } = useTranslation()
  const navigate = useNavigate()
  const queryClient = useQueryClient()

  const mutation = useMutation<ExportRun, unknown, () => Promise<ExportRun>>({
    mutationFn: async (begin) => {
      // Step 1: ask the function's endpoint to start the run
      const exportRun = await begin()
      // Step 2: a sync run is already a file: hand it to the user
      if (exportRun.status === 'completed') {
        await downloadExportRun(exportRun)
      }
      return exportRun
    },
    onSuccess: (exportRun) => {
      // Step 3: a queued run continues elsewhere; a failed one reports why
      if (exportRun.status === 'processing') {
        toast(t('exports.startedInBackground'), {
          action: { label: t('exports.openMyExports'), onClick: () => navigate(MY_EXPORTS_PATH) },
        })
      } else if (exportRun.status === 'failed') {
        toast.error(exportRun.error_message ?? t('exports.errors.jobFailed'))
      }
    },
    onError: async (error) => {
      toast.error(await resolveStartErrorMessage(error, t, i18n))
    },
    // Step 4: the sidebar counter follows every start
    onSettled: () => queryClient.invalidateQueries({ queryKey: exportKeys.runsSummary }),
  })

  const { mutate } = mutation
  const start = useCallback((begin: () => Promise<ExportRun>) => mutate(begin), [mutate])

  return { start, isStarting: mutation.isPending }
}
