import { validationErrors } from '@/features/ai-assistant-settings/validation-errors'

/** The 422 of the fallbacks section carries one message per refused reserve, under `reserves.<index>`. */
const RESERVE_ERROR_KEY = /^reserves\.(\d+)$/

/** Refusals by 1-based position, the way `FallbackList` shows them; empty when the error is not a 422. */
export function reserveErrorsByPosition(error: unknown): Record<number, string> {
  const byPosition: Record<number, string> = {}
  for (const [key, message] of Object.entries(validationErrors(error))) {
    const match = RESERVE_ERROR_KEY.exec(key)
    if (match) byPosition[Number(match[1]) + 1] = message
  }

  return byPosition
}
