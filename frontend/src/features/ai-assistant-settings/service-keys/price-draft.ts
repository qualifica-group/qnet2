import type { ModelPrices } from '@/features/ai-assistant-settings/contracts'

/** Prices as typed in the editor: text, empty string when not set. Reasoning is not edited here. */
export interface PriceDraft {
  input: string
  output: string
  cache_read: string
  cache_write: string
}

type DraftField = keyof PriceDraft

const DRAFT_FIELDS: readonly DraftField[] = ['input', 'output', 'cache_read', 'cache_write']
const REQUIRED_FIELDS: readonly DraftField[] = ['input', 'output']

function toText(price: string | null | undefined): string {
  return price ?? ''
}

/** Saved prices win; else the OpenRouter suggestion; else empty. */
export function initialPriceDraft(saved: ModelPrices | null, suggested: ModelPrices | null): PriceDraft {
  const source = saved ?? suggested
  return {
    input: toText(source?.input),
    output: toText(source?.output),
    cache_read: toText(source?.cache_read),
    cache_write: toText(source?.cache_write),
  }
}

/** The server stores a price with at most this many decimals (`decimal:0,6`). */
const PRICE_DECIMALS_MAX = 6
const PRICE_PATTERN = new RegExp(`^\\d*\\.?\\d{0,${PRICE_DECIMALS_MAX}}$`)

function isValidPrice(text: string): boolean {
  const value = text.trim()
  return value !== '' && PRICE_PATTERN.test(value) && Number.isFinite(Number(value)) && Number(value) >= 0
}

/** True when the field blocks the save: a mandatory price empty or a typed price that is not a number of zero or more. */
export function isPriceFieldInvalid(draft: PriceDraft, field: DraftField): boolean {
  return REQUIRED_FIELDS.includes(field) ? !isValidPrice(draft[field]) : draft[field].trim() !== '' && !isValidPrice(draft[field])
}

/** Input and output are mandatory; the cache prices may stay empty but, when typed, must be valid. */
export function isPriceDraftComplete(draft: PriceDraft): boolean {
  return DRAFT_FIELDS.every((field) => !isPriceFieldInvalid(draft, field))
}

/** The prices to send; `reasoning` is carried over untouched from the saved row. */
export function toPricesPayload(draft: PriceDraft, reasoning: string | null = null): ModelPrices {
  const optional = (text: string) => (text.trim() === '' ? null : text.trim())
  return {
    input: draft.input.trim(),
    output: draft.output.trim(),
    cache_read: optional(draft.cache_read),
    cache_write: optional(draft.cache_write),
    reasoning,
  }
}
