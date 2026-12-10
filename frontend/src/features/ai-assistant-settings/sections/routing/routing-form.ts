import { z } from 'zod'
import type { RoutingSectionData } from '@/features/ai-assistant-settings/sections/routing/types'

export const ROUTING_SORTS = ['throughput', 'price', 'latency'] as const
export const DATA_COLLECTIONS = ['deny', 'allow'] as const

export const routingSchema = z.object({
  zdr: z.boolean(),
  data_collection: z.enum(DATA_COLLECTIONS),
  require_parameters: z.boolean(),
  sort: z.enum(ROUTING_SORTS),
})

export type RoutingFormValues = z.infer<typeof routingSchema>

export function toRoutingValues(data: RoutingSectionData): RoutingFormValues {
  return data
}

export function toRoutingPayload(values: RoutingFormValues): RoutingFormValues {
  return values
}
