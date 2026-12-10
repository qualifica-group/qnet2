import { describe, expect, it } from 'vitest'
import { chosenModelIdsOf } from '@/features/ai-assistant-settings/sections/service/service-form'
import type { AiSettingsSections } from '@/features/ai-assistant-settings/types'

describe('chosenModelIdsOf', () => {
  it('lists the main model and then the reserves, without the empty ones', () => {
    const sections = { model: { model_id: 'claude-opus' }, fallbacks: { reserves: ['claude-haiku', ''] } } as unknown as AiSettingsSections

    expect(chosenModelIdsOf(sections)).toEqual(['claude-opus', 'claude-haiku'])
  })

  it('is empty while the settings are not loaded', () => {
    expect(chosenModelIdsOf(undefined)).toEqual([])
  })
})
