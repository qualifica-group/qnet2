import type { ChainErrors, ChainField } from '@/features/ai-assistant-settings/chain/chain-types'
import { validationErrors } from '@/features/ai-assistant-settings/validation-errors'

/** `positions` and `positions.<index>`: the refusals about the whole chain (e.g. its duration against the timeouts). */
const CHAIN_ERROR_KEY = /^positions(\.\d+)?$/
const POSITION_ERROR_KEY = /^positions\.(\d+)\.(model_id|reasoning_effort|preferred_providers)(?:\.(\d+))?$/

/** The 422 of the chain section: one message per refused field of a position, plus the ones about the whole list. */
export function chainErrors(error: unknown): { byPosition: ChainErrors; general: string | null } {
  const byPosition: ChainErrors = {}
  let general: string | null = null
  for (const [key, message] of Object.entries(validationErrors(error))) {
    const match = POSITION_ERROR_KEY.exec(key)
    if (match) {
      const index = Number(match[1])
      const current = byPosition[index]
      byPosition[index] =
        match[3] === undefined
          ? { ...current, [match[2] as ChainField]: message }
          : { ...current, providers: { ...current?.providers, [Number(match[3])]: message } }
    } else if (CHAIN_ERROR_KEY.test(key)) {
      general ??= message
    }
  }

  return { byPosition, general }
}
