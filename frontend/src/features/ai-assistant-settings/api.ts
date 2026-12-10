import { apiClient } from '@/api/client'
import type { ApiResponse } from '@/api/types'
import type { AiService, CatalogProvidersResponse } from '@/features/ai-assistant-settings/contracts'
import type {
  AiAssistantSettings,
  AiSettingsSectionKey,
} from '@/features/ai-assistant-settings/types'

/** The browser only talks to QNET2: the backend reads OpenRouter and caches the lists. */
export async function fetchAiAssistantSettings(): Promise<AiAssistantSettings> {
  const { data } = await apiClient.get<ApiResponse<AiAssistantSettings>>('/ai-assistant/settings')
  return data.data
}

/** Saves one section; the answer is the whole settings, as the read. */
export async function updateAiAssistantSettingsSection(
  section: AiSettingsSectionKey,
  payload: object,
): Promise<AiAssistantSettings> {
  const { data } = await apiClient.put<ApiResponse<AiAssistantSettings>>(`/ai-assistant/settings/${section}`, payload)
  return data.data
}

/** Applies the key of one service on its own; the answer is the whole settings, which never hold the key. */
export async function applyServiceKey(service: AiService, apiKey: string): Promise<AiAssistantSettings> {
  const { data } = await apiClient.put<ApiResponse<AiAssistantSettings>>(`/ai-assistant/service-keys/${service}`, { api_key: apiKey })
  return data.data
}

/** Removes the key of one service. */
export async function removeServiceKey(service: AiService): Promise<AiAssistantSettings> {
  const { data } = await apiClient.delete<ApiResponse<AiAssistantSettings>>(`/ai-assistant/service-keys/${service}`)
  return data.data
}

/** The providers of a model on OpenRouter, filtered by the criteria saved on the server and by the level of the position. */
export async function fetchProviderCatalog(model: string, reasoningEffort: string | null): Promise<CatalogProvidersResponse> {
  const { data } = await apiClient.get<ApiResponse<CatalogProvidersResponse>>('/ai-assistant/catalog/providers', {
    params: { service: 'openrouter', model, reasoning_effort: reasoningEffort ?? undefined },
  })
  return data.data
}
