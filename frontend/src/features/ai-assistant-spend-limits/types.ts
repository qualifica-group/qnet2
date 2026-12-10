/** Contract of spec 0458 (`.scratch/limiti-spesa-ai/spec.md`): spend limits of the AI assistant. Amounts are strings in dollars, instants ISO 8601. */

export const SPEND_PERIODS = ['daily', 'weekly', 'monthly'] as const

export type SpendPeriod = (typeof SPEND_PERIODS)[number]

export interface SpendLimitAuthor {
  id: number
  name: string
}

export interface NamedRef {
  id: number
  name: string
}

/** What the three readings share. */
export interface SpendLimitReading {
  period: SpendPeriod
  period_started_at: string
  next_reset_at: string
}

export interface ResettableRow {
  spent_usd: string
  reset_at: string | null
  reset_by: SpendLimitAuthor | null
}

export interface CompanySpendLimit extends SpendLimitReading, ResettableRow {
  /** Null: no limit. */
  amount_usd: string | null
}

export type LimitSource = 'own' | 'function' | 'default' | null

export interface UserSpendLimitRow extends ResettableRow {
  id: number
  name: string
  functions: NamedRef[]
  /** The person's own limit; null when none. */
  amount_usd: string | null
  effective: { amount_usd: string | null; source: LimitSource; function: NamedRef | null }
  updated_at: string | null
  updated_by: SpendLimitAuthor | null
}

export interface UserSpendLimits extends SpendLimitReading {
  default_amount_usd: string | null
  items: UserSpendLimitRow[]
}

export type FunctionType = 'business_unit' | 'business_service' | null

export interface FunctionSpendLimitRow extends ResettableRow {
  id: number
  name: string
  type: FunctionType
  members_count: number
  amount_usd: string | null
  member_amount_usd: string | null
  updated_at: string | null
  updated_by: SpendLimitAuthor | null
}

export interface FunctionSpendLimits extends SpendLimitReading {
  items: FunctionSpendLimitRow[]
}

export interface CompanySpendLimitPayload {
  period: SpendPeriod
  amount_usd: string | null
}

export interface UserSpendLimitsPayload {
  period: SpendPeriod
  default_amount_usd: string | null
  items: { id: number; amount_usd: string | null }[]
}

export interface FunctionSpendLimitsPayload {
  period: SpendPeriod
  items: { id: number; amount_usd: string | null; member_amount_usd: string | null }[]
}
