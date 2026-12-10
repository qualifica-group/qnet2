import { describe, expect, it } from 'vitest'
import { toGeneralPayload, toGeneralValues } from '@/features/ai-assistant-settings/sections/general/general-form'
import type { GeneralSectionData } from '@/features/ai-assistant-settings/sections/general/types'

const saved: GeneralSectionData = { enabled: true }

describe('general section form', () => {
  it('maps the saved data to the switch alone, no amount (spec 0458)', () => {
    expect(toGeneralValues({ ...saved, spend_cap_person_usd: '5.50' } as GeneralSectionData)).toEqual({ enabled: true })
  })

  it('sends only the switch', () => {
    expect(toGeneralPayload({ enabled: false })).toEqual({ enabled: false })
  })
})
