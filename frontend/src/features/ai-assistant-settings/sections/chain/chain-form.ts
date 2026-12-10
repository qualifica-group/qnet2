import { z } from 'zod'
import { MAX_CHAIN_POSITIONS } from '@/features/ai-assistant-settings/chain/chain-types'
import type { ChainSectionData } from '@/features/ai-assistant-settings/chain/chain-types'

/** The server decides which models and providers are valid; the form only keeps the list well formed. */
export const chainSchema = z.object({
  positions: z
    .array(
      z.object({
        model_id: z.string().min(1),
        reasoning_effort: z.string().nullable(),
        preferred_provider: z.string().nullable(),
      }),
    )
    .min(1)
    .max(MAX_CHAIN_POSITIONS),
})

export type ChainFormValues = z.infer<typeof chainSchema>

export function toChainValues(data: ChainSectionData): ChainFormValues {
  return { positions: data.positions }
}

export function toChainPayload(values: ChainFormValues) {
  return { positions: values.positions }
}
