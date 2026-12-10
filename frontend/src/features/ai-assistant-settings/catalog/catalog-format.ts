import type { ModelDescriptor } from '@/features/ai-assistant-settings/contracts'

const BINARY_K = 1024
const DECIMAL_K = 1000
const MILLION = 1_000_000
const BINARY_MILLION = BINARY_K * BINARY_K

/** Context size as the model makers write it: 131072 → "128K", 1000000 → "1M". Only powers of two (32768, 131072, 1048576, ...) read in 1024; any other size (128000) reads in 1000. */
export function formatContext(tokens: number): string {
  if (tokens < DECIMAL_K) {
    return String(tokens)
  }
  if (tokens >= MILLION) {
    const millions = tokens % BINARY_MILLION === 0 ? tokens / BINARY_MILLION : tokens / MILLION

    return `${Math.round(millions * 10) / 10}M`
  }

  const blocks = tokens / BINARY_K

  return `${Math.round(Number.isInteger(blocks) && (blocks & (blocks - 1)) === 0 ? blocks : tokens / DECIMAL_K)}K`
}

/** A model with no input or output price: on a direct service it cannot be chosen (its cost would be unknown). */
export const isUnpriced = (model: ModelDescriptor) => model.prices.input === null || model.prices.output === null
