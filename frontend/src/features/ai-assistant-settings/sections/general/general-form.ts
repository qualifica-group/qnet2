import { z } from 'zod'
import { CAP_DECIMALS } from '@/features/ai-assistant-costs/format'
import type { TFunction } from 'i18next'
import type { GeneralSectionData } from '@/features/ai-assistant-settings/sections/general/types'

/** Same rule as the backend `decimal:0,2`, `min:0`, written the Italian way (comma) or with the point: empty means "no cap". */
const MONEY_PATTERN = /^\d{1,10}([.,]\d{1,2})?$/

/** A cap as the field shows it: Italian decimal comma and two decimals ("4" and "4.5" read "4,00" and "4,50"). Text that is not an amount is left as typed. */
export function formatCapText(text: string): string {
  return MONEY_PATTERN.test(text) ? Number(text.replace(',', '.')).toFixed(CAP_DECIMALS).replace('.', ',') : text
}

const capToPayload = (text: string): string | null => (text === '' ? null : text.replace(',', '.'))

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
    spend_cap_person_usd: formatCapText(data.spend_cap_person_usd ?? ''),
    spend_cap_total_usd: formatCapText(data.spend_cap_total_usd ?? ''),
  }
}

export function toGeneralPayload(values: GeneralFormValues): GeneralSectionData {
  return {
    ...values,
    spend_cap_person_usd: capToPayload(values.spend_cap_person_usd),
    spend_cap_total_usd: capToPayload(values.spend_cap_total_usd),
  }
}
