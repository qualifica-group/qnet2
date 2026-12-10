import { amountToPayload, formatAmountText, isValidAmountText } from '@/features/ai-assistant-spend-limits/amount'
import type { UserSpendLimitRow } from '@/features/ai-assistant-spend-limits/types'

type Effective = UserSpendLimitRow['effective']

/** The own limit as the field shows it: the unsaved text, else the saved amount. */
export const ownTextOf = (row: UserSpendLimitRow, draft: string | undefined): string => draft ?? formatAmountText(row.amount_usd ?? '')

const fromDefault = (defaultText: string, saved: Effective): Effective => {
  if (!isValidAmountText(defaultText)) return saved
  const amount = amountToPayload(defaultText)
  return { amount_usd: amount, source: amount === null ? null : 'default', function: null }
}

/**
 * The limit in force and its origin as they will be once saved, from what is typed (same rule as the backend, spec 0458):
 * an own limit prevails; without it, the highest limit of the functions, else the general one.
 * The amounts of the functions are not in this reading: where they could decide, the saved reading stays.
 */
export function effectiveWhileTyping(row: UserSpendLimitRow, ownText: string, defaultText: string): Effective {
  if (!isValidAmountText(ownText)) return row.effective
  const own = amountToPayload(ownText)
  if (own !== null) return { amount_usd: own, source: 'own', function: null }
  if (row.functions.length === 0) return fromDefault(defaultText, row.effective)
  return row.effective.source === 'own' || row.effective.source === 'function' ? row.effective : fromDefault(defaultText, row.effective)
}
