import type { ModelDescriptor } from '@/features/ai-assistant-settings/contracts'

/** A reserve whose descriptor is not known (the catalog is still loading or does not list it): the id stands for its name. */
export function unknownReserve(id: string): ModelDescriptor {
  return {
    id,
    name: id,
    family: '',
    released_at: null,
    context_length: 0,
    max_output_tokens: null,
    inputs: ['text'],
    outputs: ['text'],
    reasoning_levels: [],
    reasoning_default: null,
    reasoning_required: false,
    supports_tools: null,
    prices: { input: null, output: null, cache_read: null, cache_write: null, reasoning: null },
    tool_usage_7d: null,
    trend_rank: null,
  }
}

/** The descriptors of the reserve ids, in order: from what is known, else a stand-in made of the id. */
export function describeReserves(ids: string[], known: Record<string, ModelDescriptor>): ModelDescriptor[] {
  return ids.map((id) => (Object.hasOwn(known, id) ? known[id] : undefined) ?? unknownReserve(id))
}
