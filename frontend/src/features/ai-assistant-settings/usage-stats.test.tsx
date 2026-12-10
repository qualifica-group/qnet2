// @vitest-environment jsdom
import { createInstance } from 'i18next'
import { render, screen } from '@testing-library/react'
import { I18nextProvider, initReactI18next } from 'react-i18next'
import { describe, expect, it } from 'vitest'
import { usageStatsEn, usageStatsIt } from './usage-stats-i18n'
import { UsageSourceNote } from './usage-source-note'
import {
  buildUsageColumns,
  compareToolUsage,
  compareTrend,
  formatToolUsage,
  usageUnavailableKey,
  type UsageStats,
} from './usage-stats'

function i18nFor(lng: 'it' | 'en') {
  const i18n = createInstance()
  void i18n.use(initReactI18next).init({
    lng,
    resources: { it: { aiAssistantUsage: usageStatsIt }, en: { aiAssistantUsage: usageStatsEn } },
    interpolation: { escapeValue: false },
  })
  return i18n
}

const stats = (over: Partial<UsageStats> = {}): UsageStats => ({
  trend_rank: {},
  tool_usage_7d: {},
  as_of: '2026-12-10T02:00:00.000Z',
  unavailable_reason: null,
  ...over,
})

describe('usage columns', () => {
  it('shows a dash for a model outside the first 50 and a compact count otherwise', () => {
    expect(formatToolUsage(null, 'en')).toBe('—')
    expect(formatToolUsage(1_234_567_890, 'en')).toBe('1.2B')
    expect(formatToolUsage(0, 'en')).toBe('0')
  })

  it('orders by trend with the most used first and unknown models last in both directions', () => {
    expect(compareTrend(1, 5)).toBeLessThan(0)
    expect(compareTrend(5, 1)).toBeGreaterThan(0)
    expect(compareTrend(null, 3, false)).toBeGreaterThan(0)
    expect(compareTrend(null, 3, true)).toBeLessThan(0) // AG Grid inverts the result when descending
  })

  it('orders by tool usage with the highest first and unknown models last', () => {
    expect(compareToolUsage(900, 100)).toBeLessThan(0)
    expect(compareToolUsage(100, 900)).toBeGreaterThan(0)
    expect(compareToolUsage(null, 100, false)).toBeGreaterThan(0)
    expect(compareToolUsage(null, 100, true)).toBeLessThan(0)
    expect(compareToolUsage(null, null, false)).toBe(0)
  })

  it('maps the fixed reason to a text key', () => {
    expect(usageUnavailableKey('no_key')).toBe('unavailable.noKey')
    expect(usageUnavailableKey('unavailable')).toBe('unavailable.notResponding')
    expect(usageUnavailableKey(null)).toBeNull()
  })
})

describe('buildUsageColumns', () => {
  it('builds the two sortable columns with the translated headers', () => {
    const i18n = i18nFor('en')
    const [trend, usage] = buildUsageColumns(i18n.getFixedT('en', 'aiAssistantUsage'), 'en')
    expect([trend.colId, usage.colId]).toEqual(['trend_rank', 'tool_usage_7d'])
    expect([trend.headerName, usage.headerName]).toEqual([usageStatsEn.columns.trend, usageStatsEn.columns.toolUsage])
    const cmp = usage.comparator as (a: number | null, b: number | null, na: unknown, nb: unknown, d: boolean) => number
    expect(cmp(900, 100, null, null, false)).toBeLessThan(0)
  })
})

describe('UsageSourceNote', () => {
  it('shows the mandatory attribution with the date in Italian', () => {
    render(
      <I18nextProvider i18n={i18nFor('it')}>
        <UsageSourceNote stats={stats()} />
      </I18nextProvider>,
    )
    expect(screen.getByText('Fonte: OpenRouter (openrouter.ai/rankings), aggiornato al 10/12/2026')).toBeTruthy()
  })

  it('shows the fixed text instead of the date when the ranking is unavailable', () => {
    render(
      <I18nextProvider i18n={i18nFor('en')}>
        <UsageSourceNote stats={stats({ as_of: null, unavailable_reason: 'no_key' })} />
      </I18nextProvider>,
    )
    expect(screen.getByText(usageStatsEn.unavailable.noKey)).toBeTruthy()
    expect(screen.queryByText(/Source: OpenRouter/)).toBeNull()
  })
})
