import type { ModelDescriptor } from '@/features/ai-assistant-settings/contracts'
import { compareToolUsage, compareTrend } from '@/features/ai-assistant-settings/usage-stats'

export const MODEL_ORDERS = ['recent', 'cost', 'trend', 'toolUsage'] as const
export type ModelOrder = (typeof MODEL_ORDERS)[number]

/** Orders that need the usage figures of OpenRouter. */
export const USAGE_ORDERS: ModelOrder[] = ['trend', 'toolUsage']

/** Cost of a model per million tokens: input plus output price; null when either is unknown. */
export function modelCost(model: ModelDescriptor): number | null {
  const { input, output } = model.prices

  return input === null || output === null ? null : Number(input) + Number(output)
}

function compareCost(a: ModelDescriptor, b: ModelDescriptor): number {
  const costA = modelCost(a)
  const costB = modelCost(b)
  if (costA === null || costB === null) {
    return costA === costB ? 0 : costA === null ? 1 : -1
  }

  return costA - costB
}

function compareRecent(a: ModelDescriptor, b: ModelDescriptor): number {
  if (a.released_at === null || b.released_at === null) {
    return a.released_at === b.released_at ? 0 : a.released_at === null ? 1 : -1
  }

  return Date.parse(b.released_at) - Date.parse(a.released_at)
}

const COMPARATORS: Record<ModelOrder, (a: ModelDescriptor, b: ModelDescriptor) => number> = {
  recent: compareRecent,
  cost: compareCost,
  trend: (a, b) => compareTrend(a.trend_rank, b.trend_rank),
  toolUsage: (a, b) => compareToolUsage(a.tool_usage_7d, b.tool_usage_7d),
}

/** The models in the chosen order: newest first, cheapest first, best trend first, most tool use first. Unknown values stay last. */
export function sortModels(models: ModelDescriptor[], order: ModelOrder): ModelDescriptor[] {
  return [...models].sort(COMPARATORS[order])
}
