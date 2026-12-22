import { useState } from 'react'
import { useMutation } from '@tanstack/react-query'
import axios from 'axios'
import { useTranslation } from 'react-i18next'
import { toast } from 'sonner'
import type { ApiErrorResponse } from '@/api/types'
import { importUserTaxCodes } from '@/features/users/tax-code-import/api'
import { apiErrorMessage } from '@/lib/forbidden-message'

/** First server message on the `file` field (422), else the envelope message, else the fallback. */
function fileErrorMessage(error: unknown, fallback: string): string {
  if (!axios.isAxiosError<Partial<ApiErrorResponse>>(error)) return fallback
  return error.response?.data?.errors?.file?.[0] ?? error.response?.data?.message ?? fallback
}

/** Two-step import: choosing a file previews it (dry run), confirming writes the valid rows. */
export function useTaxCodeImport(onApplied: () => void) {
  const { t, i18n } = useTranslation()
  const [file, setFile] = useState<File | null>(null)

  const preview = useMutation({ mutationFn: (selected: File) => importUserTaxCodes(selected, true) })
  const apply = useMutation({
    mutationFn: (selected: File) => importUserTaxCodes(selected, false),
    onSuccess: ({ applied, summary }) => {
      if (!applied) return
      toast.success(t('users.taxCodeImport.done', { count: summary.added + summary.replaced }))
      onApplied()
    },
    onError: (error) => toast.error(apiErrorMessage(error, t('users.taxCodeImport.error'), i18n)),
  })

  // The apply step answers like the preview when nothing was left to write in the meantime.
  const result = apply.data && !apply.data.applied ? apply.data : preview.data

  const selectFile = (selected: File | null) => {
    setFile(selected)
    apply.reset()
    if (selected) preview.mutate(selected)
    else preview.reset()
  }

  return {
    selectFile,
    result,
    requestError: preview.isError ? fileErrorMessage(preview.error, t('users.taxCodeImport.error')) : null,
    isPreviewing: preview.isPending,
    isApplying: apply.isPending,
    canConfirm: file !== null && result !== undefined && result.changes.length > 0 && !apply.isPending,
    confirm: () => {
      if (file) apply.mutate(file)
    },
  }
}
