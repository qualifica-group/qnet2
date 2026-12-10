import { describe, expect, it } from 'vitest'
import type { TFunction } from 'i18next'
import { buildModelSchema, toModelPayload, toModelValues } from '@/features/ai-assistant-settings/sections/model/model-form'

const t = ((key: string) => key) as unknown as TFunction

describe('model section form', () => {
  it('requires a model and sends only the model id', () => {
    expect(buildModelSchema(t).safeParse({ model_id: '' }).success).toBe(false)
    expect(toModelPayload(toModelValues({ model_id: 'acme/text-pro', service: 'openrouter' }))).toEqual({ model_id: 'acme/text-pro' })
  })

  it('refuses an id made of spaces only', () => {
    expect(buildModelSchema(t).safeParse({ model_id: '   ' }).success).toBe(false)
  })
})
