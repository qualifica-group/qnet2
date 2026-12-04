import { describe, expect, it } from 'vitest'
import {
  applyReportFilterView,
  isSameReportFilterView,
  toReportFilterViewFilters,
  type ReportFilterViewOptions,
} from '@/features/request-management/report-filter-views'
import { requestReportDefaultValues } from '@/features/request-management/request-report-schema'

// Spec 0454 D-2/D-3: what a saved filter keeps and how it is applied.

const OPTIONS: ReportFilterViewOptions = {
  categories: [
    { key: 'gol', label: 'GOL', depth: 0, parent_key: null, path_label: 'GOL' },
    { key: 'apl', label: 'APL', depth: 0, parent_key: null, path_label: 'APL' },
  ],
  operators: [
    { key: '11', label: 'Ada', site_keys: ['3'] },
    { key: '12', label: 'Zoe', site_keys: ['7'] },
  ],
  sites: [
    { key: '3', label: 'Via Roma' },
    { key: '7', label: 'Corso Italia' },
  ],
}

const CURRENT = {
  ...requestReportDefaultValues(['gol', 'apl'], ['11', '12'], ['3', '7']),
  date_from: '2026-11-01',
  date_to: '2026-11-30',
}

describe('toReportFilterViewFilters', () => {
  it('keeps the normalized selection without the period, absent lists as null', () => {
    expect(
      toReportFilterViewFilters({ date_from: '2026-11-01', category_keys: ['gol'], row_mode: 'all', operator_keys: ['11'] }),
    ).toEqual({ category_keys: ['gol'], row_mode: 'all', operator_keys: ['11'], site_keys: null })
  })
})

describe('applyReportFilterView', () => {
  it('replaces the selection and keeps the period', () => {
    const next = applyReportFilterView(
      CURRENT,
      { category_keys: ['apl'], row_mode: 'operators_only', operator_keys: ['12'], site_keys: ['7'] },
      OPTIONS,
    )

    expect(next).toEqual({
      date_from: '2026-11-01',
      date_to: '2026-11-30',
      category_keys: ['apl'],
      row_mode: 'operators_only',
      operator_keys: ['12'],
      site_keys: ['7'],
    })
  })

  it('turns null into every operator and site the report offers', () => {
    const next = applyReportFilterView(
      { ...CURRENT, operator_keys: ['11'], site_keys: ['3'] },
      { category_keys: ['gol'], row_mode: 'all', operator_keys: null, site_keys: null },
      OPTIONS,
    )

    expect(next.operator_keys).toEqual(['11', '12'])
    expect(next.site_keys).toEqual(['3', '7'])
  })

  it('drops keys the actor cannot see, falling back to every one when nothing survives', () => {
    const next = applyReportFilterView(
      CURRENT,
      { category_keys: ['gol', 'gone'], row_mode: 'all', operator_keys: ['99'], site_keys: ['3', '42'] },
      OPTIONS,
    )

    expect(next.category_keys).toEqual(['gol'])
    expect(next.operator_keys).toEqual(['11', '12'])
    expect(next.site_keys).toEqual(['3'])
  })
})

describe('isSameReportFilterView', () => {
  const base = { category_keys: ['gol', 'apl'], row_mode: 'all' as const, operator_keys: ['11'], site_keys: null }

  it('ignores the order of the keys', () => {
    expect(isSameReportFilterView(base, { ...base, category_keys: ['apl', 'gol'] })).toBe(true)
  })

  it('tells "every one" from an explicit list, and different rows apart', () => {
    expect(isSameReportFilterView(base, { ...base, operator_keys: null })).toBe(false)
    expect(isSameReportFilterView(base, { ...base, site_keys: ['3'] })).toBe(false)
    expect(isSameReportFilterView(base, { ...base, row_mode: 'total_only' })).toBe(false)
  })
})
