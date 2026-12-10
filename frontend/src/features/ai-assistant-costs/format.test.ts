import { beforeEach, describe, expect, it } from 'vitest'
import i18n from '@/i18n'
import { formatCount, formatShare, formatUsd } from '@/features/ai-assistant-costs/format'
import { currentMonthPeriod, isValidPeriod } from '@/features/ai-assistant-costs/period'

beforeEach(async () => {
  await i18n.changeLanguage('en')
})

describe('formatUsd', () => {
  const NBSP = '\u00a0'

  it('writes dollars in Italian format with the symbol at the end, 2 to 4 decimals', () => {
    expect(formatUsd('0.062749')).toBe(`0,0627${NBSP}$`)
    expect(formatUsd('1.5')).toBe(`1,50${NBSP}$`)
    expect(formatUsd('0.00012')).toBe(`0,0001${NBSP}$`)
    expect(formatUsd('0.1234567')).toBe(`0,1235${NBSP}$`)
    expect(formatUsd(3)).toBe(`3,00${NBSP}$`)
  })

  it('writes zero with two decimals and a non-zero amount under 0,0001 as "less than"', () => {
    expect(formatUsd('0.000000000000')).toBe(`0,00${NBSP}$`)
    expect(formatUsd('0.00004')).toBe(`< 0,0001${NBSP}$`)
  })

  it('groups thousands, also the four-digit ones, whatever the interface language', async () => {
    expect(formatUsd('12345.5')).toBe(`12.345,50${NBSP}$`)
    expect(formatUsd('1234.5')).toBe(`1.234,50${NBSP}$`)
    await i18n.changeLanguage('it')
    expect(formatUsd('1234.5')).toBe(`1.234,50${NBSP}$`)
  })

  it('rounds to the requested maximum, two for the caps', () => {
    expect(formatUsd('4', 2)).toBe(`4,00${NBSP}$`)
    expect(formatUsd('4.256', 2)).toBe(`4,26${NBSP}$`)
  })
})

describe('formatCount', () => {
  it('writes counts with the separators of the interface language', async () => {
    await i18n.changeLanguage('it')

    expect(formatCount(34000)).toBe('34.000')
  })
})

describe('formatShare', () => {
  it('writes a share as a percent with one decimal at most, in the interface language', async () => {
    await i18n.changeLanguage('en')
    expect(formatShare(0.6857)).toBe('68.6%')

    await i18n.changeLanguage('it')
    expect(formatShare(0.5)).toMatch(/^50\s?%$/)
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
