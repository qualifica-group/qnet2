import { useQuery } from '@tanstack/react-query'
import type { AxiosError } from 'axios'
import { apiClient } from '@/api/client'
import type { ApiResponse } from '@/api/types'
import type { ModelDescriptor, ModelFamily } from '@/features/ai-assistant-settings/contracts'

/** `GET /ai-assistant/models`: the whole filtered catalog and its families, in one answer. */
export interface OpenRouterCatalog {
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
