import { describe, expect, it } from 'vitest'
import type { FormatRule, FormatRuleCategory, FormatRuleColumn } from '@/features/request-management/format-rules-api'
import {
  columnsForCategories,
  formatRuleColor,
  formatRuleErrors,
  matchesFormatRule,
  moveDraft,
  newDraft,
  toDraft,
  toRule,
  withCategories,
} from '@/features/request-management/format-rules'

// Spec 0453 AC-006 (page side): the same cases as ReportFormatRuleSetTest.

const COLORS = [
  { key: 'red', fill: '#F8A3A3', text: '#7F1D1D' },
  { key: 'yellow', fill: '#FBE38A', text: '#713F12' },
  { key: 'gray', fill: '#D4D4D8', text: '#27272A' },
  { key: 'blue', fill: '#A8CBF5', text: '#1E3A8A' },
]
const COLUMNS: FormatRuleColumn[] = [
  { key: 'telefonate', label: 'N. Telefonate' },
  { key: 'richiami', label: 'Richiami' },
  { key: 'associati', label: 'Associati' },
]
const CATEGORIES: FormatRuleCategory[] = [
  { key: '10', label: 'GOL', path_label: 'GOL', depth: 0, parent_key: null, columns: ['telefonate'] },
  { key: '20', label: 'APL', path_label: 'APL', depth: 0, parent_key: null, columns: ['telefonate', 'richiami'] },
]

function rule(overrides: Partial<FormatRule>): FormatRule {
  return { column_key: 'telefonate', operator: 'gt', value: 5, value_to: null, color: 'red', category_keys: [], ...overrides }
}

describe('matchesFormatRule', () => {
  it.each([
    ['gt', 6, null, true],
    ['gt', 5, null, false],
    ['gte', 5, null, true],
    ['gte', 4, null, false],
    ['lt', 4, null, true],
    ['lt', 5, null, false],
    ['lte', 5, null, true],
    ['lte', 6, null, false],
    ['eq', 5, null, true],
    ['eq', 0, null, false],
    ['neq', 0, null, true],
    ['neq', 5, null, false],
    ['between', 5, 8, true],
    ['between', 8, 8, true],
    ['between', 9, 8, false],
    ['between', 5, null, false],
  ] as const)('%s with cell %i (upper bound %s) is %s', (operator, cell, valueTo, expected) => {
    expect(matchesFormatRule(operator, cell, 5, valueTo)).toBe(expected)
  })
})

describe('formatRuleColor', () => {
  const rules = [
    rule({ operator: 'eq', value: 0, color: 'gray', category_keys: ['10'] }),
    rule({ operator: 'gt', value: 5, color: 'red' }),
    rule({ operator: 'gt', value: 2, color: 'yellow' }),
    rule({ operator: 'eq', value: 0, color: 'blue' }),
  ]

  it('takes the first matching rule, scoped rules only in their categories', () => {
    expect(formatRuleColor(rules, COLORS, '10', 'telefonate', 0)?.key).toBe('gray')
    expect(formatRuleColor(rules, COLORS, '20', 'telefonate', 0)?.key).toBe('blue')
    expect(formatRuleColor(rules, COLORS, '20', 'telefonate', 7)?.key).toBe('red')
    expect(formatRuleColor(rules, COLORS, '20', 'telefonate', 3)?.key).toBe('yellow')
    expect(formatRuleColor(rules, COLORS, '20', 'telefonate', 1)).toBeNull()
    expect(formatRuleColor(rules, COLORS, '20', 'richiami', 7)).toBeNull()
  })
})

describe('columns limited to the chosen categories (D-8)', () => {
  it('offers every column for all categories, the union of their columns otherwise', () => {
    expect(columnsForCategories(COLUMNS, CATEGORIES, []).map((column) => column.key)).toEqual(['telefonate', 'richiami', 'associati'])
    expect(columnsForCategories(COLUMNS, CATEGORIES, ['10']).map((column) => column.key)).toEqual(['telefonate'])
    expect(columnsForCategories(COLUMNS, CATEGORIES, ['10', '20']).map((column) => column.key)).toEqual(['telefonate', 'richiami'])
  })

  it('moves a rule to a column the new categories have', () => {
    const draft = { ...newDraft(COLUMNS, COLORS), column_key: 'richiami' }

    expect(withCategories(draft, ['20'], COLUMNS, CATEGORIES).column_key).toBe('richiami')
    expect(withCategories(draft, ['10'], COLUMNS, CATEGORIES)).toMatchObject({ column_key: 'telefonate', category_keys: ['10'] })
  })
})

describe('formatRuleErrors', () => {
  const base = toDraft(rule({}))

  it('accepts a complete rule and rejects empty, decimal or negative values', () => {
    expect(formatRuleErrors(base, COLUMNS, CATEGORIES)).toEqual([])
    expect(formatRuleErrors({ ...base, value: '' }, COLUMNS, CATEGORIES)).toEqual(['value'])
    expect(formatRuleErrors({ ...base, value: '1.5' }, COLUMNS, CATEGORIES)).toEqual(['value'])
    expect(formatRuleErrors({ ...base, value: '-1' }, COLUMNS, CATEGORIES)).toEqual(['value'])
  })

  it('needs an upper bound not below the value for "between"', () => {
    expect(formatRuleErrors({ ...base, operator: 'between', value_to: '' }, COLUMNS, CATEGORIES)).toEqual(['valueTo'])
    expect(formatRuleErrors({ ...base, operator: 'between', value_to: '4' }, COLUMNS, CATEGORIES)).toEqual(['range'])
    expect(formatRuleErrors({ ...base, operator: 'between', value_to: '5' }, COLUMNS, CATEGORIES)).toEqual([])
  })

  it('rejects a column not active in the chosen categories', () => {
    expect(formatRuleErrors({ ...base, column_key: 'associati', category_keys: ['10'] }, COLUMNS, CATEGORIES)).toEqual(['column'])
  })
})

describe('drafts', () => {
  it('round-trips a rule and drops the upper bound unless "between"', () => {
    expect(toRule(toDraft(rule({ operator: 'between', value_to: 9 })))).toEqual(rule({ operator: 'between', value_to: 9 }))
    expect(toRule({ ...toDraft(rule({})), value_to: '9' }).value_to).toBeNull()
  })

  it('moves an item up or down and leaves the edges alone', () => {
    expect(moveDraft(['a', 'b', 'c'], 1, -1)).toEqual(['b', 'a', 'c'])
    expect(moveDraft(['a', 'b', 'c'], 1, 1)).toEqual(['a', 'c', 'b'])
    expect(moveDraft(['a', 'b'], 0, -1)).toEqual(['a', 'b'])
  })
})
