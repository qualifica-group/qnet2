import { z } from 'zod'
import type { TFunction } from 'i18next'
import type { GeneralSectionData } from '@/features/ai-assistant-settings/sections/general/types'

/** Same rule as the backend `decimal:0,2`, `min:0`: empty means "no cap". */
const MONEY_PATTERN = /^\d{1,10}(\.\d{1,2})?$/

export function buildGeneralSchema(t: TFunction) {
  const cap = z.string().refine((value) => value === '' || MONEY_PATTERN.test(value), t('general.validation.cap'))

  return z.object({
    enabled: z.boolean(),
    spend_cap_person_usd: cap,
    spend_cap_total_usd: cap,
  })
}

export type GeneralFormValues = z.infer<ReturnType<typeof buildGeneralSchema>>

export function toGeneralValues(data: GeneralSectionData): GeneralFormValues {
  return {
    enabled: data.enabled,
    spend_cap_person_usd: data.spend_cap_person_usd ?? '',
    spend_cap_total_usd: data.spend_cap_total_usd ?? '',
  }
}

export function toGeneralPayload(values: GeneralFormValues): GeneralSectionData {
  return {
    ...values,
    spend_cap_person_usd: values.spend_cap_person_usd === '' ? null : values.spend_cap_person_usd,
    spend_cap_total_usd: values.spend_cap_total_usd === '' ? null : values.spend_cap_total_usd,
  }
}
