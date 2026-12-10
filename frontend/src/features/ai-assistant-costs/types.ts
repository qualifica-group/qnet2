import type { SpendPeriod } from '@/features/ai-assistant-spend-limits/types'

/** Contract of GET /api/ai-assistant/costs (spec 0433): figures and counts only, never message text. Money is a decimal string in dollars. */
export interface AiCostTotals {
  cost_usd: string
  requests: number
  input_tokens: number
  output_tokens: number
  cache_read_tokens: number
  reasoning_tokens: number
}

export interface AiCostDay {
  date: string
  cost_usd: string
  requests: number
}

/** One calendar day of the period, days without activity included; requests are turns by outcome. */
export interface AiCostDaily {
  date: string
  cost_usd: string
  moving_average_usd: string
  completed: number
  failed: number
  limit_reached: number
}

export interface AiCostFunction {
  business_function_id: number | null
  name: string | null
  cost_usd: string
  requests: number
  /** Cost of the previous period of the same length, for the dashed contour of the rose. */
  previous_cost_usd: string
}

export interface AiCostUser {
  user_id: number
  name: string | null
  cost_usd: string
  requests: number
  input_tokens: number
  output_tokens: number
}

export interface AiCostModel {
  model_id: string
  cost_usd: string
  requests: number
  input_tokens: number
  output_tokens: number
}

export interface AiCostCaps {
  /** Period of the company-wide limit (spec 0458): the spent below is the spent of this period. */
  period?: SpendPeriod
  month: string
  spent_total_usd: string
  spend_cap_total_usd: string | null
  spend_cap_person_usd: string | null
}

export interface AiCostReport {
  period: { from: string; to: string }
  totals: AiCostTotals
  by_day: AiCostDay[]
  daily: AiCostDaily[]
  /** Null when the period has no request. */
  average_cost_per_request_usd: string | null
  by_function: AiCostFunction[]
  by_user: AiCostUser[]
  by_model: AiCostModel[]
  caps: AiCostCaps
}

/** Inclusive period, both `YYYY-MM-DD`. */
export interface AiCostPeriod {
  from: string
  to: string
}
