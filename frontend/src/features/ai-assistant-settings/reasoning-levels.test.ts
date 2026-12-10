import { describe, expect, it } from 'vitest'
import { reasoningLevelLocales } from '@/features/ai-assistant-settings/reasoning-level-locales'
import type { ModelDescriptor } from '@/features/ai-assistant-settings/contracts'
import {
  allowedReasoningLevels,
  defaultReasoningLevel,
  resolveReasoningLevel,
  sanitizeReasoningLevel,
} from '@/features/ai-assistant-settings/reasoning-levels'

function model(levels: string[], def: string | null, required = false): ModelDescriptor {
  return {
    id: 'acme/m',
    name: 'm',
    family: 'Acme',
    released_at: null,
    context_length: 128000,
    max_output_tokens: null,
    inputs: ['text'],
    outputs: ['text'],
    reasoning_levels: levels,
    reasoning_default: def,
    reasoning_required: required,
    supports_tools: true,
    prices: { input: '1', output: '2', cache_read: null, cache_write: null, reasoning: null },
    tool_usage_7d: null,
    trend_rank: null,
  }
}

describe('reasoning level rules', () => {
  it('offers the levels plus "none" unless reasoning is mandatory', () => {
    expect(allowedReasoningLevels(model(['high', 'low'], 'low'))).toEqual(['high', 'low', 'none'])
    expect(allowedReasoningLevels(model(['high', 'none'], 'high', true))).toEqual(['high'])
    expect(allowedReasoningLevels(model([], null))).toEqual([])
  })

  it('preselects the default and never "none" when mandatory', () => {
    expect(defaultReasoningLevel(model(['high', 'low'], 'low'))).toBe('low')
    expect(defaultReasoningLevel(model(['high', 'low'], 'none', true))).toBe('high')
    expect(defaultReasoningLevel(model(['high', 'low'], null))).toBeNull()
  })

  it('drops a saved level the model does not allow', () => {
    expect(sanitizeReasoningLevel(model(['high'], 'high'), 'high')).toBe('high')
    expect(sanitizeReasoningLevel(model(['high'], 'high'), 'low')).toBeNull()
    expect(sanitizeReasoningLevel(model(['high'], 'high', true), 'none')).toBeNull()
    expect(resolveReasoningLevel(model(['high', 'low'], 'low'), 'xhigh')).toBe('low')
  })
})

describe('reasoning level texts', () => {
  it('has Italian texts for every level of the English file', () => {
    expect(Object.keys(reasoningLevelLocales.it.levels).sort()).toEqual(Object.keys(reasoningLevelLocales.en.levels).sort())
  })
})
