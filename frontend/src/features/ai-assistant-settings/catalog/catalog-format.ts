const BINARY_K = 1024
const DECIMAL_K = 1000
const MILLION = 1_000_000

/** Context size as the model makers write it: 131072 → "128K", 1000000 → "1M". Binary multiples read in 1024, the rest in 1000. */
export function formatContext(tokens: number): string {
  if (tokens < DECIMAL_K) {
    return String(tokens)
  }
  if (tokens >= MILLION) {
    return `${Math.round((tokens / MILLION) * 10) / 10}M`
  }

  return `${Math.round(tokens % BINARY_K === 0 ? tokens / BINARY_K : tokens / DECIMAL_K)}K`
}
