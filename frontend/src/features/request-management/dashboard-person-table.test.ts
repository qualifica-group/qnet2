import { describe, expect, it } from 'vitest'
import type { RequestDashboardCategory, RequestDashboardChart } from '@/features/request-management/dashboard-api'
import { buildPersonTable, personColumnKey } from '@/features/request-management/dashboard-person-table'
import type { RequestReportCategory } from '@/features/request-management/report-api'

function operatorChart(
  categoryKey: string,
  indicatorKey: string,
  indicatorLabel: string,
  points: RequestDashboardChart['points'],
): RequestDashboardChart {
  return {
    id: `operator-${categoryKey}-${indicatorKey}`,
    scope: 'operator',
    indicator_key: indicatorKey,
    indicator_label: indicatorLabel,
    points,
  }
}

const APL: RequestDashboardCategory = {
  key: '1',
  label: 'APL',
  summary: [],
  charts: [
    { id: 'indicator-1', scope: 'indicator', indicator_key: null, indicator_label: null, points: [] },
    operatorChart('1', 'phone_calls', 'N. Telefonate', [
      { label: 'Ada Rossi', value: 4 },
      { label: 'Non assegnato', value: 2 },
    ]),
    operatorChart('1', 'associated', 'Associati', [
      { label: 'Ada Rossi', value: 1, breakdown: [{ label: 'Chiusa', value: 1 }] },
      { label: 'Non assegnato', value: 0 },
    ]),
  ],
}

const APPRENTICESHIP: RequestDashboardCategory = {
  key: '2',
  label: 'Apprendistato',
  summary: [],
  charts: [operatorChart('2', 'phone_calls', 'N. Telefonate', [{ label: 'Zoe Bianchi', value: 7 }])],
}

const TOTAL_ONLY: RequestDashboardCategory = {
  key: '3',
  label: 'Consulenza',
  summary: [],
  charts: [{ id: 'indicator-3', scope: 'indicator', indicator_key: null, indicator_label: null, points: [] }],
}

/** "Apprendistato" is a subcategory of "APL": its heading carries the parent's name. */
const BRANCHES: RequestReportCategory[] = [
  { key: '1', label: 'APL', depth: 0, parent_key: null, path_label: 'APL' },
  { key: '2', label: 'Apprendistato', depth: 1, parent_key: '1', path_label: 'APL - Apprendistato' },
]

describe('buildPersonTable', () => {
  it('gives every category its own columns, one per indicator, in the report order', () => {
    const table = buildPersonTable([APL, APPRENTICESHIP], BRANCHES, 'Non assegnato')

    expect(table?.groups.map((group) => [group.label, group.columns.map((column) => column.label)])).toEqual([
      ['APL', ['N. Telefonate', 'Associati']],
      ['APL - Apprendistato', ['N. Telefonate']],
    ])
    expect(table?.groups[1].columns[0]).toMatchObject({ key: personColumnKey('2', 'phone_calls'), indicatorKey: 'phone_calls', max: 7 })
  })

  it('merges each operator into ONE row across categories, keyed by category and indicator', () => {
    const table = buildPersonTable([APL, APPRENTICESHIP], BRANCHES, 'Non assegnato')
    const ada = table?.rows.find((row) => row.label === 'Ada Rossi')

    expect(table?.rows.map((row) => row.label)).toEqual(['Ada Rossi', 'Non assegnato', 'Zoe Bianchi'])
    expect(ada?.values).toEqual({ '1::phone_calls': 4, '1::associated': 1 })
    expect(ada?.breakdowns).toEqual({ '1::associated': [{ label: 'Chiusa', value: 1 }] })
    expect(table?.rows.find((row) => row.label === 'Zoe Bianchi')?.values).toEqual({ '2::phone_calls': 7 })
    expect(table?.rows.find((row) => row.label === 'Non assegnato')?.unassigned).toBe(true)
  })

  it('keeps the category own name when its report branch is not listed', () => {
    expect(buildPersonTable([APPRENTICESHIP], [], undefined)?.groups[0].label).toBe('Apprendistato')
  })

  it('adds no column for a category without operator rows, and is null when none has any', () => {
    expect(buildPersonTable([TOTAL_ONLY, APPRENTICESHIP], BRANCHES, undefined)?.groups.map((group) => group.key)).toEqual(['2'])
    expect(buildPersonTable([TOTAL_ONLY], BRANCHES, undefined)).toBeNull()
  })
})
