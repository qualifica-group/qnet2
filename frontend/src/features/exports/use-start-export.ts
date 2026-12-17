import { useCallback } from 'react'
import { useMutation, useQueryClient } from '@tanstack/react-query'
import { useTranslation } from 'react-i18next'
import { useNavigate } from 'react-router-dom'
import { toast } from 'sonner'
import type { TFunction, i18n as I18nInstance } from 'i18next'
import { downloadExportRun } from '@/features/exports/api'
import { useExportFeedback, type ExportOutcome } from '@/features/exports/export-feedback-context'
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

/** The outcome of a started run, as the export modal shows it. */
function outcomeOf(exportRun: ExportRun, t: TFunction): ExportOutcome {
  if (exportRun.status === 'completed') return { phase: 'downloaded', exportRun }
  if (exportRun.status === 'processing') return { phase: 'background', exportRun }
  return { phase: 'failed', message: exportRun.error_message ?? t('exports.errors.jobFailed') }
}

/**
 * The one way every export starts (spec 0465 D-7). `begin` posts to the
 * function's own start endpoint and returns the run: a completed run (sync)
 * downloads at once, a processing one (async) continues in the background, a
 * failed one says why. The export modal follows it from the click to the
 * outcome; when the user closed it meanwhile, a toast tells the outcome. No
 * polling: the run page and the notification take over. Callbacks sit in the
 * mutation options so they still fire when the menu item that started the
 * export unmounts.
 */
export function useStartExport() {
  const { t, i18n } = useTranslation()
  const navigate = useNavigate()
  const queryClient = useQueryClient()
  const feedback = useExportFeedback()

  const openMyExports = useCallback(() => navigate(MY_EXPORTS_PATH), [navigate])

  const toastOutcome = useCallback(
    (outcome: ExportOutcome) => {
      if (outcome.phase === 'downloaded') {
        toast.success(t('exports.feedback.downloaded.toast', { file: outcome.exportRun.original_filename }))
      } else if (outcome.phase === 'background') {
        toast(t('exports.startedInBackground'), {
          action: { label: t('exports.openMyExports'), onClick: openMyExports },
        })
      } else {
        toast.error(outcome.message)
      }
    },
    [openMyExports, t],
  )

  const report = useCallback(
    (outcome: ExportOutcome) => {
      if (!feedback?.settle(outcome)) toastOutcome(outcome)
    },
    [feedback, toastOutcome],
  )

  const mutation = useMutation<ExportRun, unknown, () => Promise<ExportRun>>({
    // Step 1: the modal says the file is being prepared
    onMutate: () => feedback?.begin(openMyExports),
    mutationFn: async (begin) => {
      // Step 2: ask the function's endpoint to start the run
      const exportRun = await begin()
      // Step 3: a sync run is already a file: hand it to the user
      if (exportRun.status === 'completed') {
        await downloadExportRun(exportRun)
      }
      return exportRun
    },
    // Step 4: the outcome, in the modal (or a toast once it was closed)
    onSuccess: (exportRun) => report(outcomeOf(exportRun, t)),
    onError: async (error) => {
      report({ phase: 'failed', message: await resolveStartErrorMessage(error, t, i18n) })
    },
    // Step 5: the sidebar counter follows every start
    onSettled: () => queryClient.invalidateQueries({ queryKey: exportKeys.runsSummary }),
  })

  const { mutate } = mutation
  const start = useCallback((begin: () => Promise<ExportRun>) => mutate(begin), [mutate])

  return { start, isStarting: mutation.isPending }
}
