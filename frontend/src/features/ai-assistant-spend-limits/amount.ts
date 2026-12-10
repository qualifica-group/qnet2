import { CAP_DECIMALS } from '@/features/ai-assistant-costs/format'

/** Same rule as the backend `decimal:0,2`, `min:0`, written the Italian way (comma) or with the point: empty means "no limit". */
const MONEY_PATTERN = /^\d{1,10}([.,]\d{1,2})?$/

export const isValidAmountText = (text: string): boolean => text === '' || MONEY_PATTERN.test(text)

/** An amount as the field shows it: Italian decimal comma and two decimals ("4" and "4.5" read "4,00" and "4,50"). Text that is not an amount is left as typed. */
export function formatAmountText(text: string): string {
  return MONEY_PATTERN.test(text) ? Number(text.replace(',', '.')).toFixed(CAP_DECIMALS).replace('.', ',') : text
}

/** What the API takes: null for "no limit", else dollars with two decimals and the point. Call it on a valid text only. */
export const amountToPayload = (text: string): string | null =>
  text === '' ? null : Number(text.replace(',', '.')).toFixed(CAP_DECIMALS)
