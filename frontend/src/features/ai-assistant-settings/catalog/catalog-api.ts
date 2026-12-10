import { useQuery } from '@tanstack/react-query'
import type { AxiosError } from 'axios'
import { apiClient } from '@/api/client'
import type { ApiResponse } from '@/api/types'
import type { AiService, ModelDescriptor, ModelFamily } from '@/features/ai-assistant-settings/contracts'
import type { UsageStats } from '@/features/ai-assistant-settings/usage-stats'

/**
 * `GET /ai-assistant/models?service=`: the whole filtered catalog of a service and its families, in one answer.
 * Only OpenRouter models carry trend and tool usage; `as_of` and `unavailable_reason` say where those come from
 * or why they are empty.
 */
export interface ServiceCatalog extends Pick<UsageStats, 'as_of' | 'unavailable_reason'> {
  models: ModelDescriptor[]
  families: ModelFamily[]
}

export const serviceCatalogKey = (service: AiService) => ['ai-assistant-settings', 'catalog', service] as const

/** The backend caches the list for the time set in "Avanzate": no point in refetching sooner. */
const CATALOG_STALE_MS = 60_000

export async function fetchServiceCatalog(service: AiService): Promise<ServiceCatalog> {
  const { data } = await apiClient.get<ApiResponse<ServiceCatalog>>('/ai-assistant/models', { params: { service } })
  return data.data
}

export function useServiceCatalog(service: AiService) {
  return useQuery<ServiceCatalog, AxiosError>({
    queryKey: serviceCatalogKey(service),
    queryFn: () => fetchServiceCatalog(service),
    staleTime: CATALOG_STALE_MS,
  })
}

export const useOpenRouterCatalog = () => useServiceCatalog('openrouter')
