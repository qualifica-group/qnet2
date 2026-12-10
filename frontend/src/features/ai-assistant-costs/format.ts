import i18n from '@/i18n'

const AMOUNT_LOCALE = 'it-IT'
const MIN_DECIMALS = 2
/** Costs and prices carry at most this many decimals; the ledger keeps the full precision, only the display rounds. */
const MAX_DECIMALS = 4
/** Spend caps are whole-cent amounts. */
export const CAP_DECIMALS = 2
const CURRENCY_SYMBOL = '$'
const NBSP = '\u00a0'

function formatAmount(amount: number, maximumFractionDigits: number): string {
  const digits = amount.toLocaleString(AMOUNT_LOCALE, {
    minimumFractionDigits: MIN_DECIMALS,
    maximumFractionDigits,
    useGrouping: 'always',
  })

  return `${digits}${NBSP}${CURRENCY_SYMBOL}`
}

/**
 * Every dollar amount of the assistant: Italian format, symbol at the end, from 2 up to `maximumFractionDigits` decimals (4 for costs and prices, 2 for
 * the caps). A non-zero amount that would show as zero reads "< 0,0001 $". Display only: totals are summed on the full-precision values before this runs.
 */
export function formatUsd(value: string | number, maximumFractionDigits: number = MAX_DECIMALS): string {
  const amount = Number(value)
  const smallest = 10 ** -maximumFractionDigits

  return amount !== 0 && Math.abs(amount) < smallest / 2
    ? `< ${formatAmount(smallest, maximumFractionDigits)}`
    : formatAmount(amount, maximumFractionDigits)
}

export function formatCount(value: number): string {
  return value.toLocaleString(i18n.language)
}

/** A 0..1 share as a percent of the interface language, one decimal at most. */
export function formatShare(value: number): string {
  return value.toLocaleString(i18n.language, { style: 'percent', maximumFractionDigits: 1 })
}
