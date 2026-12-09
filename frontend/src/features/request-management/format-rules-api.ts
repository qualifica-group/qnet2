import { apiClient } from '@/api/client'
import type { ApiResponse } from '@/api/types'

/** The comparisons of a conditional formatting rule (spec 0453 D-2), in the backend enum order. */
export const FORMAT_OPERATORS = ['gt', 'gte', 'lt', 'lte', 'eq', 'neq', 'between'] as const

export type FormatOperator = (typeof FORMAT_OPERATORS)[number]

/** One rule, as saved: `category_keys` empty = every category. */
export interface FormatRule {
  column_key: string
  operator: FormatOperator
  value: number
  /** Upper bound, only for `between` (both bounds included). */
  value_to: number | null
  color: string
  category_keys: string[]
}

/** A palette entry: fill and text, `#RRGGBB`, the same in the page and in Excel. */
export interface FormatColor {
  key: string
  fill: string
  text: string
}

export interface FormatRuleColumn {
  key: string
  /** The report heading of the column, rendered as-is. */
  label: string
}

/** A report category a rule may be limited to, with the columns configured for it. */
export interface FormatRuleCategory {
  key: string
  label: string
  path_label: string
  depth: number
  parent_key: string | null
  columns: string[]
}

export interface FormatRulesConfig {
  rules: FormatRule[]
  columns: FormatRuleColumn[]
  categories: FormatRuleCategory[]
  colors: FormatColor[]
  max_rules: number
}

/** `GET {basePath}/report/format-rules`. */
export async function fetchFormatRules(basePath: string): Promise<FormatRulesConfig> {
  const { data } = await apiClient.get<ApiResponse<FormatRulesConfig>>(`${basePath}/report/format-rules`)
  return data.data
}

/** `PUT {basePath}/report/format-rules`: replaces every rule, the order being the priority. */
export async function saveFormatRules(basePath: string, rules: FormatRule[]): Promise<FormatRulesConfig> {
  const { data } = await apiClient.put<ApiResponse<FormatRulesConfig>>(`${basePath}/report/format-rules`, { rules })
  return data.data
}
