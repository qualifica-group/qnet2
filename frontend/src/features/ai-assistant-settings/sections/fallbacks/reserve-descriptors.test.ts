import { describe, expect, it } from 'vitest'
import type { ModelDescriptor } from '@/features/ai-assistant-settings/contracts'
import { describeReserves } from '@/features/ai-assistant-settings/sections/fallbacks/reserve-descriptors'

describe('describeReserves', () => {
  it('uses the known descriptor, else a stand-in made of the id', () => {
    const known = { 'a/b': { id: 'a/b', name: 'Model B' } as ModelDescriptor }

    expect(describeReserves(['a/b', 'c/d'], known).map((model) => model.name)).toEqual(['Model B', 'c/d'])
  })

  it('does not take an inherited property of the lookup object for a descriptor', () => {
    expect(describeReserves(['constructor'], {})[0].name).toBe('constructor')
  })
})
