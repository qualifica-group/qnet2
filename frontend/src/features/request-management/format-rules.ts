import type {
  FormatColor,
  FormatOperator,
  FormatRule,
  FormatRuleCategory,
  FormatRuleColumn,
} from '@/features/request-management/format-rules-api'

/** Upper limit of a rule value, the same as the server's. */
export const MAX_FORMAT_VALUE = 1_000_000

/**
 * A rule being edited: the values are the raw text of their inputs, so an
 * empty or wrong entry stays visible until it is fixed.
 */
export interface FormatRuleDraft {
  /** Local identity for React keys and focus; never sent. */
  id: string
  column_key: string
  operator: FormatOperator
  value: string
  value_to: string
  color: string
  category_keys: string[]
}

export type FormatRuleError = 'column' | 'value' | 'valueTo' | 'range'

/** Does the cell value satisfy the comparison? `between` includes both bounds. */
export function matchesFormatRule(operator: FormatOperator, cell: number, value: number, valueTo: number | null): boolean {
  switch (operator) {
    case 'gt':
      return cell > value
    case 'gte':
      return cell >= value
    case 'lt':
      return cell < value
    case 'lte':
      return cell <= value
    case 'eq':
      return cell === value
    case 'neq':
      return cell !== value
    case 'between':
      return valueTo !== null && cell >= value && cell <= valueTo
  }
}

/**
 * The color of one cell (spec 0453 D-3): the FIRST rule, top down, naming
 * this column, applying to this category (no categories = all) and matching
 * the value. Null when none does. Mirrors `ReportFormatRuleSet::colorFor()`.
 */
export function formatRuleColor(
  rules: FormatRule[],
  colors: FormatColor[],
  categoryKey: string,
  columnKey: string,
  value: number,
): FormatColor | null {
  const rule = rules.find(
    (candidate) =>
      candidate.column_key === columnKey &&
      (candidate.category_keys.length === 0 || candidate.category_keys.includes(categoryKey)) &&
      matchesFormatRule(candidate.operator, value, candidate.value, candidate.value_to),
  )

  return rule ? (colors.find((color) => color.key === rule.color) ?? null) : null
}

/**
 * The columns a rule may name (D-8): every column for all categories,
 * otherwise those configured in at least one of the chosen categories, in
 * catalog order.
 */
export function columnsForCategories(
  columns: FormatRuleColumn[],
  categories: FormatRuleCategory[],
  categoryKeys: string[],
): FormatRuleColumn[] {
  if (categoryKeys.length === 0) {
    return columns
  }
  const active = new Set(
    categories.filter((category) => categoryKeys.includes(category.key)).flatMap((category) => category.columns),
  )

  return columns.filter((column) => active.has(column.key))
}

function parseCount(text: string): number | null {
  const trimmed = text.trim()
  if (!/^\d+$/.test(trimmed)) {
    return null
  }
  const parsed = Number(trimmed)

  return parsed <= MAX_FORMAT_VALUE ? parsed : null
}

/** What is wrong with a draft, field by field; empty = ready to save. */
export function formatRuleErrors(
  draft: FormatRuleDraft,
  columns: FormatRuleColumn[],
  categories: FormatRuleCategory[],
): FormatRuleError[] {
  const errors: FormatRuleError[] = []
  const allowed = columnsForCategories(columns, categories, draft.category_keys)
  if (!allowed.some((column) => column.key === draft.column_key)) {
    errors.push('column')
  }
  const value = parseCount(draft.value)
  if (value === null) {
    errors.push('value')
  }
  if (draft.operator === 'between') {
    const valueTo = parseCount(draft.value_to)
    if (valueTo === null) {
      errors.push('valueTo')
    } else if (value !== null && valueTo < value) {
      errors.push('range')
    }
  }

  return errors
}

let draftSequence = 0

function nextDraftId(): string {
  draftSequence += 1
  return `format-rule-${draftSequence}`
}

export function toDraft(rule: FormatRule): FormatRuleDraft {
  return {
    id: nextDraftId(),
    column_key: rule.column_key,
    operator: rule.operator,
    value: String(rule.value),
    value_to: rule.value_to === null ? '' : String(rule.value_to),
    color: rule.color,
    category_keys: rule.category_keys,
  }
}

/** A valid draft as the payload of the PUT; call only when `formatRuleErrors` is empty. */
export function toRule(draft: FormatRuleDraft): FormatRule {
  return {
    column_key: draft.column_key,
    operator: draft.operator,
    value: Number(draft.value.trim()),
    value_to: draft.operator === 'between' ? Number(draft.value_to.trim()) : null,
    color: draft.color,
    category_keys: draft.category_keys,
  }
}

/** A new rule, ready to read as a sentence: first column, "superiore a", empty value, first color, all categories. */
export function newDraft(columns: FormatRuleColumn[], colors: FormatColor[]): FormatRuleDraft {
  return {
    id: nextDraftId(),
    column_key: columns[0]?.key ?? '',
    operator: 'gt',
    value: '',
    value_to: '',
    color: colors[0]?.key ?? '',
    category_keys: [],
  }
}

export function duplicateDraft(draft: FormatRuleDraft): FormatRuleDraft {
  return { ...draft, id: nextDraftId() }
}

/** The list with the item at `index` moved by `offset` (-1 up, +1 down); unchanged at the edges. */
export function moveDraft<T>(items: T[], index: number, offset: -1 | 1): T[] {
  const target = index + offset
  if (target < 0 || target >= items.length) {
    return items
  }
  const next = [...items]
  ;[next[index], next[target]] = [next[target], next[index]]

  return next
}

/**
 * Changing the categories may leave the column outside the ones they have:
 * the rule then moves to the first column they do have, instead of keeping
 * a column it could never color.
 */
export function withCategories(
  draft: FormatRuleDraft,
  categoryKeys: string[],
  columns: FormatRuleColumn[],
  categories: FormatRuleCategory[],
): FormatRuleDraft {
  const allowed = columnsForCategories(columns, categories, categoryKeys)
  const columnKey = allowed.some((column) => column.key === draft.column_key)
    ? draft.column_key
    : (allowed[0]?.key ?? draft.column_key)

  return { ...draft, category_keys: categoryKeys, column_key: columnKey }
}
