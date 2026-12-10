import { useQuery } from '@tanstack/react-query'
import type { AxiosError } from 'axios'
import { apiClient } from '@/api/client'
import type { ApiResponse } from '@/api/types'
import type { ModelDescriptor, ModelFamily } from '@/features/ai-assistant-settings/contracts'
import type { UsageStats } from '@/features/ai-assistant-settings/usage-stats'

/**
 * `GET /ai-assistant/models`: the whole filtered catalog and its families, in one answer. Trend and tool usage
 * are in each model; `as_of` and `unavailable_reason` say where they come from or why they are empty.
 */
export interface OpenRouterCatalog extends Pick<UsageStats, 'as_of' | 'unavailable_reason'> {
  models: ModelDescriptor[]
  families: ModelFamily[]
}

export const openRouterCatalogKey = ['ai-assistant-settings', 'openrouter-catalog'] as const

/** The backend caches the list for the time set in "Avanzate": no point in refetching sooner. */
const CATALOG_STALE_MS = 60_000

export async function fetchOpenRouterCatalog(): Promise<OpenRouterCatalog> {
  const { data } = await apiClient.get<ApiResponse<OpenRouterCatalog>>('/ai-assistant/models')
  return data.data
}

export function useOpenRouterCatalog() {
  return useQuery<OpenRouterCatalog, AxiosError>({
    queryKey: openRouterCatalogKey,
    queryFn: fetchOpenRouterCatalog,
    staleTime: CATALOG_STALE_MS,
  })
}
