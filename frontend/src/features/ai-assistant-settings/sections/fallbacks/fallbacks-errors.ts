import axios from 'axios'

/** The 422 of the fallbacks section carries one message per refused reserve, under `reserves.<index>`. */
const RESERVE_ERROR_KEY = /^reserves\.(\d+)$/

/** Refusals by 1-based position, the way `FallbackList` shows them; empty when the error is not a 422. */
export function reserveErrorsByPosition(error: unknown): Record<number, string> {
  if (!axios.isAxiosError(error) || error.response?.status !== 422) return {}

  const errors = (error.response.data?.errors ?? {}) as Record<string, string[]>
  const byPosition: Record<number, string> = {}
  for (const [key, messages] of Object.entries(errors)) {
    const match = RESERVE_ERROR_KEY.exec(key)
    if (match && messages[0]) byPosition[Number(match[1]) + 1] = messages[0]
  }

  return byPosition
}
