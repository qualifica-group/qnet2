import { useQuery } from '@tanstack/react-query'
import type { AxiosError } from 'axios'
import { fetchAiRestrictions } from '@/features/ai-assistant/api'
import { aiAssistantKeys } from '@/features/ai-assistant/query-keys'
import type { AiRestrictions } from '@/features/ai-assistant/types'

/** The restrictions of the person, read each time the chat opens; a failed read changes nothing: the connector decides. */
export function useAiRestrictions() {
  return useQuery<AiRestrictions, AxiosError>({
    queryKey: aiAssistantKeys.restrictions,
    queryFn: fetchAiRestrictions,
  })
}
