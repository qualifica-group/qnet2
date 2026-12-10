import { describe, expect, it } from 'vitest'
import { addPosition, removePosition, reorderPositions, withPositionChange } from '@/features/ai-assistant-settings/chain/chain-positions'
import { chainErrors } from '@/features/ai-assistant-settings/chain/chain-errors'
import type { ChainPosition } from '@/features/ai-assistant-settings/chain/chain-types'

const main: ChainPosition = { model_id: 'acme/main', reasoning_effort: 'high', preferred_providers: ['fast'] }
const reserve: ChainPosition = { model_id: 'acme/reserve', reasoning_effort: 'low', preferred_providers: [] }

describe('chain positions', () => {
  it('reorders with every model keeping its own level and provider', () => {
    expect(reorderPositions([main, reserve], ['acme/reserve', 'acme/main'])).toEqual([reserve, main])
  })

  it('never removes the last position', () => {
    expect(removePosition([main, reserve], 0)).toEqual([reserve])
    expect(removePosition([main], 0)).toEqual([main])
  })

  it('adds a model with the defaults, once, up to the limit', () => {
    expect(addPosition([main], 'acme/new').positions[1]).toEqual({ model_id: 'acme/new', reasoning_effort: null, preferred_providers: [] })
    expect(addPosition([main], 'acme/main').refused).toBe('present')
    expect(addPosition([main, reserve], 'acme/new', 2).refused).toBe('full')
  })

  it('changes level and provider of one position only', () => {
    expect(withPositionChange([main, reserve], 1, { preferred_providers: ['slow', 'fast'] })).toEqual([main, { ...reserve, preferred_providers: ['slow', 'fast'] }])
  })
})

describe('chainErrors', () => {
  it('reads the refusals by position and field, and the one about the whole list', () => {
    const error = Object.assign(new Error('422'), {
      isAxiosError: true,
      response: { status: 422, data: { errors: { 'positions.1.reasoning_effort': ['no level'], 'positions.2.model_id': ['twice'], positions: ['too long'] } } },
    })

    expect(chainErrors(error)).toEqual({
      byPosition: { 1: { reasoning_effort: 'no level' }, 2: { model_id: 'twice' } },
      general: 'too long',
    })
  })

  it('reads the refusal of one provider of the list by its place', () => {
    const error = Object.assign(new Error('422'), {
      isAxiosError: true,
      response: { status: 422, data: { errors: { 'positions.0.preferred_providers.1': ['not served'], 'positions.0.preferred_providers': ['too many'] } } },
    })

    expect(chainErrors(error).byPosition).toEqual({ 0: { preferred_providers: 'too many', providers: { 1: 'not served' } } })
  })
})
