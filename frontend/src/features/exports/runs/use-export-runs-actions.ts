import { useMutation, useQueryClient } from '@tanstack/react-query'
import { useTranslation } from 'react-i18next'
import { toast } from 'sonner'
import { useConfirm } from '@/components/confirm-dialog-context'
import {
  deleteDownloadedExportRuns,
  deleteExportRun,
  downloadExportRun,
} from '@/features/exports/api'
import type { ExportRun } from '@/features/exports/types'
import { exportKeys } from '@/features/exports/query-keys'
import { apiErrorMessage } from '@/lib/forbidden-message'

/**
 * Row and header actions of "I miei export". Every success refreshes the grid through `onChanged` and the sidebar
 * counter through the summary key.
 */
export function useExportRunsActions(onChanged: () => void) {
  const { t, i18n } = useTranslation()
  const queryClient = useQueryClient()
  const confirm = useConfirm()

  const settle = () => {
    void queryClient.invalidateQueries({ queryKey: exportKeys.runsSummary })
    onChanged()
  }

  const download = useMutation({
    mutationFn: (exportRun: Pick<ExportRun, 'id' | 'original_filename'>) => downloadExportRun(exportRun),
    onSuccess: settle,
    onError: (error) => toast.error(apiErrorMessage(error, t('exportRuns.errors.download'), i18n)),
  })

  const remove = useMutation({
    mutationFn: (exportRunId: number) => deleteExportRun(exportRunId),
    onSuccess: () => {
      toast.success(t('exportRuns.deleted'))
      settle()
    },
    onError: (error) => toast.error(apiErrorMessage(error, t('exportRuns.errors.delete'), i18n)),
  })

  const removeDownloaded = useMutation({
    mutationFn: deleteDownloadedExportRuns,
    onSuccess: (deleted) => {
      toast.success(t('exportRuns.deletedDownloaded', { count: deleted }))
      settle()
    },
    onError: (error) => toast.error(apiErrorMessage(error, t('exportRuns.errors.delete'), i18n)),
  })

  const confirmRemoveDownloaded = async () => {
    const confirmed = await confirm({
      tone: 'destructive',
      title: t('exportRuns.deleteDownloaded'),
      description: t('exportRuns.deleteDownloadedConfirm'),
    })
    if (confirmed) {
      removeDownloaded.mutate()
    }
  }

  return { download, remove, removeDownloaded, confirmRemoveDownloaded }
}
