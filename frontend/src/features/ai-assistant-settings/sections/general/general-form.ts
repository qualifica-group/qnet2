import { z } from 'zod'
import type { GeneralSectionData } from '@/features/ai-assistant-settings/sections/general/types'

export function buildGeneralSchema() {
  return z.object({ enabled: z.boolean() })
}

export type GeneralFormValues = z.infer<ReturnType<typeof buildGeneralSchema>>

export function toGeneralValues(data: GeneralSectionData): GeneralFormValues {
  return { enabled: data.enabled }
}

export function toGeneralPayload(values: GeneralFormValues): GeneralSectionData {
  return values
}
