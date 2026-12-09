import { useState } from 'react'
import { useTranslation } from 'react-i18next'
import { useMutation, useQueryClient } from '@tanstack/react-query'
import { toast } from 'sonner'
import { apiErrorMessage } from '@/lib/forbidden-message'
import { useEntityDetail } from '@/hooks/use-entity-detail'
import { fetchRequestWorkPanel, updateRequestWork } from '@/features/request-management/api'
import { requestManagementKeys } from '@/features/request-management/query-keys'
import { useRequestModule } from '@/features/request-management/request-module'

const CALLBACK_FIELD = 'next_callback_at'

/**
 * The callback date shown above a request's notes, editable in place (user
 * directive 2026-11-28). It reads the work panel fresh on open, so the value
 * and the right to change it are the server's — the same field permission
 * that unlocks "Prossimo richiamo" in the work panel — and saves the same
 * sparse PATCH the panel sends (`next_callback_at` alone).
 */
export function useRequestNotesCallback(quoteId: number, fallbackValue: string | null) {
  const { t, i18n } = useTranslation()
  const module = useRequestModule()
  const queryClient = useQueryClient()
  const panelKey = requestManagementKeys.panel(module.key, quoteId)

  // Step 1: fresh panel (value + field permission); the grid row is shown until it lands.
  const { data: panel, isLoading } = useEntityDetail(
    panelKey,
    () => fetchRequestWorkPanel(module.apiBasePath, quoteId),
    true,
    { skeletonOnRefetch: false },
  )
  const ready = !isLoading && panel !== undefined
  const savedValue = ready ? panel.next_callback_at : fallbackValue
  const editable = ready && panel.permissions.fields[CALLBACK_FIELD]?.editable === true

  // Step 2: local draft, `undefined` = untouched.
  const [draft, setDraft] = useState<string | null | undefined>(undefined)
  const value = draft === undefined ? savedValue : draft

  // Step 3: sparse save; the PATCH answer becomes the panel cache.
  const mutation = useMutation({
    mutationFn: (next: string | null) =>
      updateRequestWork(module.apiBasePath, quoteId, { next_callback_at: next }),
    onSuccess: (updated) => {
      queryClient.setQueryData(panelKey, updated)
      setDraft(undefined)
      toast.success(t('requestManagement.notesDialog.callbackSaved'))
    },
    onError: (error) => {
      toast.error(apiErrorMessage(error, t('requestManagement.notesDialog.callbackError'), i18n))
    },
  })

  return {
    value,
    editable,
    isDirty: draft !== undefined && draft !== savedValue,
    isSaving: mutation.isPending,
    setValue: setDraft,
    save: () => mutation.mutate(value),
  }
}
