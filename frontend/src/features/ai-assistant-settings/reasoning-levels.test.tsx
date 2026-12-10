import { beforeEach, describe, expect, it, vi } from 'vitest'
import { fireEvent, render, screen } from '@testing-library/react'
import i18n from '@/i18n'
import type { ModelDescriptor } from '@/features/ai-assistant-settings/contracts'
import {
  allowedReasoningLevels,
  defaultReasoningLevel,
  resolveReasoningLevel,
  sanitizeReasoningLevel,
} from '@/features/ai-assistant-settings/reasoning-levels'
import { ReasoningLevelSelect } from '@/features/ai-assistant-settings/reasoning-level-select'
import { reasoningLevelLocales } from '@/features/ai-assistant-settings/reasoning-level-locales'

function model(levels: string[], def: string | null, required = false): ModelDescriptor {
  return {
    id: 'acme/m',
    name: 'm',
    family: 'Acme',
    released_at: null,
    context_length: 128000,
    max_output_tokens: null,
    inputs: ['text'],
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

describe('ReasoningLevelSelect', () => {
  const onChange = vi.fn()

  beforeEach(async () => {
    onChange.mockReset()
    for (const [lng, resources] of Object.entries(reasoningLevelLocales)) {
      i18n.addResourceBundle(lng, 'aiAssistantReasoning', resources, true, true)
    }
    await i18n.changeLanguage('en')
  })

  it('renders nothing when the model takes no level', () => {
    const { container } = render(<ReasoningLevelSelect model={model([], null)} value={null} onChange={onChange} />)
    expect(container).toBeEmptyDOMElement()
  })

  it('renders nothing without a model', () => {
    const { container } = render(<ReasoningLevelSelect model={null} value={null} onChange={onChange} />)
    expect(container).toBeEmptyDOMElement()
  })

  it('shows only the allowed levels with the default preselected', () => {
    render(<ReasoningLevelSelect model={model(['high', 'low'], 'low')} value={null} onChange={onChange} />)
    expect(screen.getAllByRole('radio').map((radio) => radio.getAttribute('value'))).toEqual(['high', 'low', 'none'])
    expect(screen.getByRole('radio', { name: 'Low (Default)' })).toBeChecked()
  })

  it('has no "none" option when reasoning is mandatory', () => {
    render(<ReasoningLevelSelect model={model(['high', 'low'], 'high', true)} value={null} onChange={onChange} />)
    expect(screen.queryByRole('radio', { name: 'None' })).toBeNull()
  })

  it('reports the chosen level', () => {
    render(<ReasoningLevelSelect model={model(['high', 'low'], 'low')} value="low" onChange={onChange} />)
    fireEvent.click(screen.getByRole('radio', { name: 'High' }))
    expect(onChange).toHaveBeenCalledWith('high')
  })

  it('has Italian texts for every level of the English file', () => {
    expect(Object.keys(reasoningLevelLocales.it.levels).sort()).toEqual(Object.keys(reasoningLevelLocales.en.levels).sort())
  })
})
