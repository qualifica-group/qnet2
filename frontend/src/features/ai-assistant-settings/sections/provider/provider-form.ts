import { z } from 'zod'
import type { ProviderSectionData } from '@/features/ai-assistant-settings/sections/provider/types'

export const providerSchema = z.object({ preferred_provider: z.string().min(1).max(120).nullable() })

export type ProviderFormValues = z.infer<typeof providerSchema>

export function toProviderValues(data: ProviderSectionData): ProviderFormValues {
  return { preferred_provider: data.preferred_provider }
}

export function toProviderPayload(values: ProviderFormValues): ProviderFormValues {
  return values
}
