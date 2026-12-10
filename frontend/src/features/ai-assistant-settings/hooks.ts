import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import type { AxiosError } from 'axios'
import {
  fetchAiAssistantSettings,
  fetchAiModelProviders,
  updateAiAssistantSettingsSection,
} from '@/features/ai-assistant-settings/api'
import type {
  AiAssistantSettings,
  AiModelProvider,
  AiSettingsSectionKey,
} from '@/features/ai-assistant-settings/types'

export const aiSettingsKeys = {
  settings: ['ai-assistant-settings', 'settings'] as const,
  providers: (modelId: string) => ['ai-assistant-settings', 'providers', modelId] as const,
}

/** Lists are cached by the backend for a few minutes: no point in refetching sooner. */
const CATALOG_STALE_MS = 60_000

export function useAiAssistantSettings() {
  return useQuery<AiAssistantSettings, AxiosError>({
    queryKey: aiSettingsKeys.settings,
    queryFn: fetchAiAssistantSettings,
  })
}

export function useUpdateAiAssistantSettingsSection(section: AiSettingsSectionKey) {
  const queryClient = useQueryClient()

  return useMutation<AiAssistantSettings, AxiosError, object>({
    mutationFn: (payload) => updateAiAssistantSettingsSection(section, payload),
    onSuccess: (saved) => {
      queryClient.setQueryData(aiSettingsKeys.settings, saved)
    },
  })
}

export function useAiModelProviders(modelId: string) {
  return useQuery<AiModelProvider[], AxiosError>({
    queryKey: aiSettingsKeys.providers(modelId),
    queryFn: () => fetchAiModelProviders(modelId),
    staleTime: CATALOG_STALE_MS,
    enabled: modelId !== '',
  })
}
