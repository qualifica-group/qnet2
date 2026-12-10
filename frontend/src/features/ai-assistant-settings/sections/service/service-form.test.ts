import { describe, expect, it } from 'vitest'
import { chosenModelIdsOf, toServicePayload, toServiceValues } from '@/features/ai-assistant-settings/sections/service/service-form'
import type { ServiceSectionData } from '@/features/ai-assistant-settings/sections/service/types'
import type { AiSettingsSections } from '@/features/ai-assistant-settings/types'

describe('chosenModelIdsOf', () => {
  it('lists the models of the chain, the main one first, without the empty ones', () => {
    const sections = { chain: { positions: [{ model_id: 'claude-opus' }, { model_id: 'claude-haiku' }, { model_id: '' }] } } as unknown as AiSettingsSections

    expect(chosenModelIdsOf(sections)).toEqual(['claude-opus', 'claude-haiku'])
  })

  it('is empty while the settings are not loaded', () => {
    expect(chosenModelIdsOf(undefined)).toEqual([])
  })
})

describe('service form round trip', () => {
  it('sends back the saved reasoning price instead of erasing it', () => {
    const data = {
      service: 'anthropic',
      credentials: {},
      key_error: null,
      direct_prices: [
        { service: 'anthropic', model_id: 'claude-opus', prices: { input: '5', output: '25', cache_read: '0.5', cache_write: null, reasoning: '30' } },
      ],
    } as unknown as ServiceSectionData

    const sent = toServicePayload(toServiceValues(data), { prices: true })

    expect(sent.direct_prices).toEqual(data.direct_prices)
  })
})
