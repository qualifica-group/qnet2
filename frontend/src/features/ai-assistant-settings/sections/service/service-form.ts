import { z } from 'zod'
import type { AiService } from '@/features/ai-assistant-settings/contracts'
import type { ServiceSectionData } from '@/features/ai-assistant-settings/sections/service/types'

export const AI_SERVICES = ['openrouter', 'anthropic', 'openai'] as const satisfies readonly AiService[]

export const serviceSchema = z.object({ service: z.enum(AI_SERVICES) })

export type ServiceFormValues = z.infer<typeof serviceSchema>

export function toServiceValues(data: ServiceSectionData): ServiceFormValues {
  return { service: data.service }
}

/** Only the service, and only when it was changed: the keys have their own routes and the prices come from OpenRouter. */
export function toServicePayload(values: ServiceFormValues, dirty: Partial<Record<keyof ServiceFormValues, unknown>>) {
  return dirty.service ? { service: values.service } : {}
}
