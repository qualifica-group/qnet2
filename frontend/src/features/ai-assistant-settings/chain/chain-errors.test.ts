import { describe, expect, it } from 'vitest'
import { chainErrors } from '@/features/ai-assistant-settings/chain/chain-errors'

const refusal = (errors: Record<string, string[]>) => ({ isAxiosError: true, response: { status: 422, data: { errors } } })

describe('chainErrors', () => {
  it('keeps the refusal of a field next to its position', () => {
    expect(chainErrors(refusal({ 'positions.1.model_id': ['Not priced'] }))).toEqual({ byPosition: { 1: { model_id: 'Not priced' } }, general: null })
  })

  it.each(['positions', 'positions.0'])('shows the refusal keyed %s as the one about the whole chain', (key) => {
    expect(chainErrors(refusal({ [key]: ['Too long for the timeouts'] }))).toEqual({ byPosition: {}, general: 'Too long for the timeouts' })
  })
})
