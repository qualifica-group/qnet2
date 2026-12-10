import { z } from 'zod'
import type { TFunction } from 'i18next'
import type { EmptyScreenSectionData } from '@/features/ai-assistant-settings/sections/empty-screen/types'

/** Same limits and count as the backend `AiEmptyScreen`. */
export const EMPTY_SCREEN_TEXT_MAX = 600
export const EMPTY_SCREEN_SUGGESTION_MAX = 160
export const EMPTY_SCREEN_SUGGESTIONS = 3
export const EMPTY_SCREEN_LOCALES = ['it', 'en'] as const

export function buildEmptyScreenSchema(t: TFunction) {
  const required = (max: number) =>
    z.string().trim().min(1, t('emptyScreen.validation.required')).max(max, t('emptyScreen.validation.max', { max }))
  const perLocale = z.object({
    text: required(EMPTY_SCREEN_TEXT_MAX),
    suggestions: z.array(required(EMPTY_SCREEN_SUGGESTION_MAX)).length(EMPTY_SCREEN_SUGGESTIONS),
  })

  return z.object({ it: perLocale, en: perLocale })
}

export type EmptyScreenFormValues = z.infer<ReturnType<typeof buildEmptyScreenSchema>>

export function toEmptyScreenValues(data: EmptyScreenSectionData): EmptyScreenFormValues {
  return data
}

export function toEmptyScreenPayload(values: EmptyScreenFormValues): EmptyScreenSectionData {
  return values
}
