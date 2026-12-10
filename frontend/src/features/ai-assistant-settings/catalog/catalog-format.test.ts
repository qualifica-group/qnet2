import { describe, expect, it } from 'vitest'
import { formatContext } from '@/features/ai-assistant-settings/catalog/catalog-format'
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
    [1500000, '1.5M'],
    [2000000, '2M'],
    [512, '512'],
  ])('writes %i as %s', (tokens, expected) => {
    expect(formatContext(tokens)).toBe(expected)
  })
})

function model(id: string, family: string, name: string): ModelDescriptor {
  return {
    id, name, family, released_at: null, context_length: 1, max_output_tokens: null, inputs: ['text'],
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
