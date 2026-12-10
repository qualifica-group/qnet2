import { z } from 'zod'
import type { ReasoningSectionData } from '@/features/ai-assistant-settings/sections/reasoning/types'

export const reasoningSchema = z.object({ reasoning_effort: z.string().nullable() })

export type ReasoningFormValues = z.infer<typeof reasoningSchema>

export function toReasoningValues(data: ReasoningSectionData): ReasoningFormValues {
  return { reasoning_effort: data.reasoning_effort }
}

export function toReasoningPayload(values: ReasoningFormValues): ReasoningSectionData {
  return values
}
