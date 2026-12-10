import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import type { AxiosError } from 'axios'
import {
  applyServiceKey,
  fetchAiAssistantSettings,
  fetchProviderCatalog,
  removeServiceKey,
  updateAiAssistantSettingsSection,
} from '@/features/ai-assistant-settings/api'
import type { AiService, CatalogProvidersResponse } from '@/features/ai-assistant-settings/contracts'
import type {
  AiAssistantSettings,
  AiSettingsSectionKey,
} from '@/features/ai-assistant-settings/types'

export const aiSettingsKeys = {
  settings: ['ai-assistant-settings', 'settings'] as const,
  catalogs: ['ai-assistant-settings', 'catalog'] as const,
  providerCatalogs: ['ai-assistant-settings', 'provider-catalog'] as const,
  providerCatalog: (modelId: string, zdr: boolean, dataCollection: string, requireParameters: boolean, reasoningEffort: string | null) =>
    ['ai-assistant-settings', 'provider-catalog', modelId, zdr, dataCollection, requireParameters, reasoningEffort] as const,
}

/** Saves answer with the whole settings: in line, so that the oldest answer never arrives after a newer one and replaces it (spec 0458). */
const SETTINGS_SAVE_SCOPE = { id: 'ai-assistant-settings-save' }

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
    scope: SETTINGS_SAVE_SCOPE,
    onSuccess: (saved) => {
      queryClient.setQueryData(aiSettingsKeys.settings, saved)
      // A new key or service lists other models: the cached catalogs are of the old one.
      if (section === 'service') void queryClient.invalidateQueries({ queryKey: aiSettingsKeys.catalogs })
    },
  })
}

/** A new or removed key lists other models: the settings answer replaces the cache and the cached catalogs are of the old key. */
function useServiceKeyMutation<TVariables>(mutationFn: (variables: TVariables) => Promise<AiAssistantSettings>) {
  const queryClient = useQueryClient()

  return useMutation<AiAssistantSettings, AxiosError, TVariables>({
    mutationFn,
    scope: SETTINGS_SAVE_SCOPE,
    onSuccess: (saved) => {
      queryClient.setQueryData(aiSettingsKeys.settings, saved)
      void queryClient.invalidateQueries({ queryKey: aiSettingsKeys.catalogs })
      void queryClient.invalidateQueries({ queryKey: aiSettingsKeys.providerCatalogs })
    },
  })
}

export function useApplyServiceKey(service: AiService) {
  return useServiceKeyMutation((apiKey: string) => applyServiceKey(service, apiKey))
}

export function useRemoveServiceKey(service: AiService) {
  return useServiceKeyMutation(() => removeServiceKey(service))
}

/** The criteria and the level of the position are part of the key: changing them lists the providers again. */
export function useProviderCatalog(
  modelId: string,
  zdr: boolean,
  dataCollection: string,
  requireParameters: boolean,
  reasoningEffort: string | null,
  enabled: boolean,
) {
  return useQuery<CatalogProvidersResponse, AxiosError>({
    queryKey: aiSettingsKeys.providerCatalog(modelId, zdr, dataCollection, requireParameters, reasoningEffort),
    queryFn: () => fetchProviderCatalog(modelId, reasoningEffort),
    staleTime: CATALOG_STALE_MS,
    enabled: enabled && modelId !== '',
  })
}
