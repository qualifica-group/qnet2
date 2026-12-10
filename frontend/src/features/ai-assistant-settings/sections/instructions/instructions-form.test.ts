import { describe, expect, it } from 'vitest'
import type { TFunction } from 'i18next'
import { buildInstructionsSchema } from '@/features/ai-assistant-settings/sections/instructions/instructions-form'

const t = ((key: string) => key) as unknown as TFunction

describe('instructions section form', () => {
  it('rejects instructions over the server limit and accepts the limit itself', () => {
    const schema = buildInstructionsSchema(t, 50)

    expect(schema.safeParse({ instructions: 'a'.repeat(51) }).success).toBe(false)
    expect(schema.safeParse({ instructions: 'a'.repeat(50) }).success).toBe(true)
  })
})
