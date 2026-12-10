import { describe, expect, it } from 'vitest'
import type { TFunction } from 'i18next'
import {
  buildGeneralSchema,
  toGeneralPayload,
  toGeneralValues,
} from '@/features/ai-assistant-settings/sections/general/general-form'
import type { GeneralSectionData } from '@/features/ai-assistant-settings/sections/general/types'

const t = ((key: string) => key) as unknown as TFunction

const saved: GeneralSectionData = { enabled: true, spend_cap_person_usd: '5.50', spend_cap_total_usd: null }

describe('general section form', () => {
  it('maps the saved data to form values (null cap becomes empty text)', () => {
    expect(toGeneralValues(saved)).toEqual({ enabled: true, spend_cap_person_usd: '5,50', spend_cap_total_usd: '' })
  })

  it('sends empty caps as null and only the fields of the section', () => {
    const payload = toGeneralPayload({ ...toGeneralValues(saved), spend_cap_person_usd: '' })

    expect(payload).toEqual({ enabled: true, spend_cap_person_usd: null, spend_cap_total_usd: null })
    expect(toGeneralPayload({ ...toGeneralValues(saved), spend_cap_total_usd: '1234,5' }).spend_cap_total_usd).toBe('1234.5')
  })

  it('rejects a bad cap and accepts a valid form', () => {
    const schema = buildGeneralSchema(t)
    const bad = schema.safeParse({ ...toGeneralValues(saved), spend_cap_total_usd: '-1' })

    expect(bad.success).toBe(false)
    expect(bad.success ? [] : bad.error.issues.map((issue) => issue.path.join('.'))).toEqual(['spend_cap_total_usd'])
    expect(schema.safeParse(toGeneralValues(saved)).success).toBe(true)
  })
})
