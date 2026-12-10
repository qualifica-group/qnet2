import { useQuery } from '@tanstack/react-query'
import type { AxiosError } from 'axios'
import { apiClient } from '@/api/client'
import type { ApiResponse } from '@/api/types'
import type { AiService, ModelPrices } from '@/features/ai-assistant-settings/contracts'

/** The backend reads the public OpenRouter catalog; null when it does not list the model. */
export async function fetchSuggestedPrices(service: AiService, modelId: string): Promise<ModelPrices | null> {
  const { data } = await apiClient.get<ApiResponse<{ prices: ModelPrices | null }>>('/ai-assistant/suggested-prices', {
    params: { service, model_id: modelId },
  })
  return data.data.prices
}

export function useSuggestedPrices(service: AiService, modelId: string) {
  return useQuery<ModelPrices | null, AxiosError>({
    queryKey: ['ai-assistant-settings', 'suggested-prices', service, modelId],
    queryFn: () => fetchSuggestedPrices(service, modelId),
    staleTime: 60_000,
    enabled: modelId !== '',
  })
}
