import i18n from '@/i18n'

const MIN_DECIMALS = 2
/** Under one dollar the cost of a turn lives in the third or fourth decimal: keep this many significant digits. */
const SIGNIFICANT_DIGITS_UNDER_ONE_DOLLAR = 4
const MAX_FRACTION_DIGITS = 20

/** A dollar amount from the ledger's decimal string: trailing zeros dropped, at least two decimals, no rounding; separators of the interface language. */
export function formatUsd(value: string): string {
  const [whole, fraction = ''] = value.split('.')
  const trimmed = fraction.replace(/0+$/, '').padEnd(MIN_DECIMALS, '0')
  const decimalSeparator = (1.1).toLocaleString(i18n.language).charAt(1)
  return `$${Number(whole).toLocaleString(i18n.language)}${decimalSeparator}${trimmed}`
}

/** A computed amount (an average): 4 significant digits under one dollar, 2 decimals from one dollar up. */
export function formatUsdRounded(value: string): string {
  const amount = Number(value)
  const underOneDollar = amount !== 0 && Math.abs(amount) < 1
  const rounded = underOneDollar ? Number(amount.toPrecision(SIGNIFICANT_DIGITS_UNDER_ONE_DOLLAR)) : amount
  const maximumFractionDigits = underOneDollar ? MAX_FRACTION_DIGITS : MIN_DECIMALS
  return `$${rounded.toLocaleString(i18n.language, { minimumFractionDigits: MIN_DECIMALS, maximumFractionDigits })}`
}

/** Chart axes and tooltips: the same amount from a number (display only, never summed). */
export function formatUsdNumber(value: number): string {
  return `$${value.toLocaleString(i18n.language, { minimumFractionDigits: MIN_DECIMALS, maximumFractionDigits: 6 })}`
}

export function formatCount(value: number): string {
  return value.toLocaleString(i18n.language)
}
