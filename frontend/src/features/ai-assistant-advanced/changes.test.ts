import { describe, expect, it } from 'vitest'
import { buildChanges } from '@/features/ai-assistant-advanced/changes'
import type { OperatingParameter } from '@/features/ai-assistant-advanced/contracts'

const calls: OperatingParameter = { name: 'agent.max_model_calls', type: 'int', default: 8, min: 1, max: 50, unit: 'calls', group: 'turn', value: 8 }
const bytes: OperatingParameter = { name: 'memory.bytes_per_token', type: 'float', default: 2, min: 1, max: 8, unit: 'bytes', group: 'memory', value: 3 }

describe('buildChanges', () => {
  it('returns nothing when no field was touched', () => {
    expect(buildChanges([calls, bytes], { 'agent.max_model_calls': '8', 'memory.bytes_per_token': '3' })).toEqual({ changes: {}, invalid: [] })
  })

  it('sends only the fields whose value changed, as numbers', () => {
    expect(buildChanges([calls, bytes], { 'agent.max_model_calls': '5', 'memory.bytes_per_token': '3' }).changes).toEqual({ 'agent.max_model_calls': 5 })
  })

  it('restores the default with null when the field is cleared or typed equal to the default', () => {
    expect(buildChanges([calls, bytes], { 'agent.max_model_calls': '8', 'memory.bytes_per_token': '' }).changes).toEqual({ 'memory.bytes_per_token': null })
    expect(buildChanges([calls, bytes], { 'memory.bytes_per_token': '2' }).changes).toEqual({ 'memory.bytes_per_token': null })
  })

  it('lists the fields with a number outside the range, a decimal for an integer, or text', () => {
    const result = buildChanges([calls, bytes], { 'agent.max_model_calls': '51', 'memory.bytes_per_token': 'abc' })
    expect(result.invalid).toEqual(['agent.max_model_calls', 'memory.bytes_per_token'])
    expect(result.changes).toEqual({})
    expect(buildChanges([calls], { 'agent.max_model_calls': '5.5' }).invalid).toEqual(['agent.max_model_calls'])
  })

  it('takes a decimal for a decimal parameter, with a comma or a dot', () => {
    expect(buildChanges([bytes], { 'memory.bytes_per_token': '2,5' }).changes).toEqual({ 'memory.bytes_per_token': 2.5 })
  })
})
