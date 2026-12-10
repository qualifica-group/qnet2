import { beforeEach, describe, expect, it } from 'vitest'
import i18n from '@/i18n'
import { formatCount, formatUsd, formatUsdRounded } from '@/features/ai-assistant-costs/format'
import { currentMonthPeriod, isValidPeriod } from '@/features/ai-assistant-costs/period'

beforeEach(async () => {
  await i18n.changeLanguage('en')
})

describe('formatUsd', () => {
  it('keeps the precision of the ledger, trimming zeros down to two decimals and never rounding', () => {
    expect(formatUsd('1.750000000000')).toBe('$1.75')
    expect(formatUsd('0.000123456789')).toBe('$0.000123456789')
    expect(formatUsd('0.000000000000')).toBe('$0.00')
    expect(formatUsd('12345.500000000000')).toBe('$12,345.50')
  })
})

describe('separators of the interface language', () => {
  it('writes amounts and counts with the separators of Italian when the interface is Italian', async () => {
    await i18n.changeLanguage('it')

    expect(formatUsd('12345.500000000000')).toBe('$12.345,50')
    expect(formatUsdRounded('0.291666666666')).toBe('$0,2917')
    expect(formatCount(34000)).toBe('34.000')
  })
})

describe('formatUsdRounded', () => {
  it('keeps 4 significant digits under one dollar and 2 decimals from one dollar up, never fewer than 2 decimals', () => {
    expect(formatUsdRounded('0.291666666666')).toBe('$0.2917')
    expect(formatUsdRounded('0.002818181818')).toBe('$0.002818')
    expect(formatUsdRounded('0.500000000000')).toBe('$0.50')
    expect(formatUsdRounded('1.756000000000')).toBe('$1.76')
    expect(formatUsdRounded('0.000000000000')).toBe('$0.00')
    expect(formatUsdRounded('12345.500000000000')).toBe('$12,345.50')
  })
})

describe('period', () => {
  it('starts on the first of the month and ends today', () => {
    expect(currentMonthPeriod(new Date(2026, 10, 26))).toEqual({ from: '2026-11-01', to: '2026-11-26' })
  })

  it('accepts only a complete, ordered period', () => {
    expect(isValidPeriod({ from: '2026-11-01', to: '2026-11-01' })).toBe(true)
    expect(isValidPeriod({ from: '2026-11-02', to: '2026-11-01' })).toBe(false)
    expect(isValidPeriod({ from: '', to: '2026-11-01' })).toBe(false)
  })
})
