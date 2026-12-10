import { describe, expect, it } from 'vitest'
import { formatContext } from '@/features/ai-assistant-settings/catalog/catalog-format'
import { sortModels } from '@/features/ai-assistant-settings/catalog/catalog-order'
import { filterModels, modelsOfFamily } from '@/features/ai-assistant-settings/catalog/catalog-search'
import type { ModelDescriptor } from '@/features/ai-assistant-settings/contracts'

describe('formatContext', () => {
  it.each([
    [128000, '128K'],
    [256000, '256K'],
    [131072, '128K'],
    [200000, '200K'],
    [262144, '256K'],
    [1000000, '1M'],
    [1048576, '1M'],
    [2097152, '2M'],
    [1500000, '1.5M'],
    [2000000, '2M'],
    [512, '512'],
  ])('writes %i as %s', (tokens, expected) => {
    expect(formatContext(tokens)).toBe(expected)
  })
})

function model(id: string, family: string, name: string): ModelDescriptor {
  return {
    id, name, family, released_at: null, context_length: 1, max_output_tokens: null, inputs: ['text'], outputs: ['text'],
    reasoning_levels: [], reasoning_default: null, reasoning_required: false, supports_tools: true,
    prices: { input: null, output: null, cache_read: null, cache_write: null, reasoning: null },
    tool_usage_7d: null, trend_rank: null,
  }
}

const models = [
  model('anthropic/claude-fable-5.2', 'Anthropic', 'Claude Fable 5.2'),
  model('aion-labs/aion-2', 'AionLabs', 'Aion 2'),
  model('openai/gpt-7', 'OpenAI', 'GPT 7'),
]

describe('catalog search', () => {
  it('keeps the models of one family', () => {
    expect(modelsOfFamily(models, 'AionLabs').map((m) => m.id)).toEqual(['aion-labs/aion-2'])
  })

  it('finds a model by family, name or id across all families, every word must match', () => {
    expect(filterModels(models, 'anthropic fable').map((m) => m.id)).toEqual(['anthropic/claude-fable-5.2'])
    expect(filterModels(models, 'GPT').map((m) => m.id)).toEqual(['openai/gpt-7'])
    expect(filterModels(models, 'aion-labs/').map((m) => m.id)).toEqual(['aion-labs/aion-2'])
    expect(filterModels(models, 'fable gpt')).toEqual([])
  })

  it('returns everything for an empty search', () => {
    expect(filterModels(models, '  ')).toHaveLength(3)
  })
})

describe('sortModels', () => {
  const priced = (id: string, input: string | null, output: string | null, extra: Partial<ModelDescriptor> = {}): ModelDescriptor => ({
    ...model(id, 'F', id),
    prices: { input, output, cache_read: null, cache_write: null, reasoning: null },
    ...extra,
  })
  const list = [
    priced('dear', '10', '30', { released_at: '2026-01-01T00:00:00Z', trend_rank: 3, tool_usage_7d: 5 }),
    priced('cheap', '1', '2', { released_at: '2026-03-01T00:00:00Z', trend_rank: 1, tool_usage_7d: 50 }),
    priced('unpriced', null, null, { released_at: null }),
  ]
  const ids = (order: Parameters<typeof sortModels>[1]) => sortModels(list, order).map((m) => m.id)

  it('puts the newest first and the undated last', () => {
    expect(ids('recent')).toEqual(['cheap', 'dear', 'unpriced'])
  })

  it('sorts by input plus output price, unpriced last', () => {
    expect(ids('cost')).toEqual(['cheap', 'dear', 'unpriced'])
  })

  it('sorts by trend position and by tool usage, unknown last', () => {
    expect(ids('trend')).toEqual(['cheap', 'dear', 'unpriced'])
    expect(ids('toolUsage')).toEqual(['cheap', 'dear', 'unpriced'])
  })
})
