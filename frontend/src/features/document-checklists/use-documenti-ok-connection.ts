import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import type { AxiosError } from 'axios'
import {
  getDocumentiOkSettings,
  testDocumentiOkConnection,
  updateDocumentiOkSettings,
} from '@/features/document-checklists/api'
import { documentChecklistKeys } from '@/features/document-checklists/query-keys'
import type {
  DocumentiOkConnectionTest,
  DocumentiOkSettings,
  UpdateDocumentiOkSettingsPayload,
} from '@/features/document-checklists/types'

/** Connection settings (loaded only while the dialog is open), save and test mutations. */
export function useDocumentiOkConnection(enabled: boolean) {
  const queryClient = useQueryClient()

  const settings = useQuery<DocumentiOkSettings, AxiosError>({
    queryKey: documentChecklistKeys.settings,
    queryFn: getDocumentiOkSettings,
    enabled,
  })

  const save = useMutation<DocumentiOkSettings, AxiosError, UpdateDocumentiOkSettingsPayload>({
    mutationFn: updateDocumentiOkSettings,
    onSuccess: (saved) => {
      queryClient.setQueryData(documentChecklistKeys.settings, saved)
    },
  })

  const test = useMutation<DocumentiOkConnectionTest, AxiosError>({
    mutationFn: testDocumentiOkConnection,
  })

  return { settings, save, test }
}
