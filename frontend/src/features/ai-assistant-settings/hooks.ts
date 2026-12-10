import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import type { AxiosError } from 'axios'
import {
  fetchAiAssistantSettings,
  fetchProviderCatalog,
  updateAiAssistantSettingsSection,
} from '@/features/ai-assistant-settings/api'
import type { CatalogProvidersResponse } from '@/features/ai-assistant-settings/contracts'
import type {
  AiAssistantSettings,
  AiSettingsSectionKey,
} from '@/features/ai-assistant-settings/types'

export const aiSettingsKeys = {
  settings: ['ai-assistant-settings', 'settings'] as const,
  catalogs: ['ai-assistant-settings', 'catalog'] as const,
  providerCatalog: (modelId: string, zdr: boolean, dataCollection: string) =>
    ['ai-assistant-settings', 'provider-catalog', modelId, zdr, dataCollection] as const,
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
      // A new key or service lists other models: the cached catalogs are of the old one.
      if (section === 'service') void queryClient.invalidateQueries({ queryKey: aiSettingsKeys.catalogs })
    },
  })
}

/** The criteria are part of the key: changing them in the routing section lists the providers again. */
export function useProviderCatalog(modelId: string, zdr: boolean, dataCollection: string, enabled: boolean) {
  return useQuery<CatalogProvidersResponse, AxiosError>({
    queryKey: aiSettingsKeys.providerCatalog(modelId, zdr, dataCollection),
    queryFn: () => fetchProviderCatalog(modelId),
    staleTime: CATALOG_STALE_MS,
    enabled: enabled && modelId !== '',
  })
}
