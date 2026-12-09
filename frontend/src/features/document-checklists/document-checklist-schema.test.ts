import { beforeAll, describe, expect, it } from 'vitest'
import i18n from '@/i18n'
import { buildDocumentChecklistSchema } from '@/features/document-checklists/document-checklist-schema'
import { buildDefaultItem } from '@/features/document-checklists/document-checklist-form-values'

/** Spec 0403 AC-023: the form schema mirrors the backend rules. */

beforeAll(async () => {
  await i18n.changeLanguage('en')
})

const schema = () => buildDocumentChecklistSchema(i18n.t)

function valid(overrides: Record<string, unknown> = {}) {
  return { name: 'Opening', code: 'OPEN_1', description: '', category_id: null, is_active: true, sections: [], items: [buildDefaultItem()], ...overrides }
}

function validWithItem(overrides: Record<string, unknown>) {
  return valid({ items: [{ ...buildDefaultItem(), name: 'ID card', ...overrides }] })
}

function errorPaths(values: unknown): string[] {
  const result = schema().safeParse(values)
  return result.success ? [] : result.error.issues.map((issue) => issue.path.join('.'))
}

describe('buildDocumentChecklistSchema (spec 0403)', () => {
  it('accepts a valid checklist', () => {
    expect(schema().safeParse(validWithItem({})).success).toBe(true)
  })

  it('accepts a checklist with no items', () => {
    expect(schema().safeParse(valid({ items: [] })).success).toBe(true)
  })

  it('rejects a code with characters outside the allowed set', () => {
    expect(errorPaths(valid({ code: 'ab c' }))).toContain('code')
  })

  it('rejects a code longer than 50 characters and a name longer than 255', () => {
    expect(errorPaths(valid({ code: 'A'.repeat(51) }))).toContain('code')
    expect(errorPaths(valid({ name: 'N'.repeat(256) }))).toContain('name')
  })

  // REQUIREMENT CHANGED (spec 0427): min/max files are replaced by the "More documents" checkbox, so the max-below-min rule is gone.
  it('validates the extracted date field only with a maximum age (AC-009)', () => {
    expect(errorPaths(validWithItem({ max_age_days: 30, date_field: 'Issue Date' }))).toContain('items.0.date_field')
    expect(errorPaths(validWithItem({ max_age_days: 30, date_field: 'a'.repeat(65) }))).toContain('items.0.date_field')
    expect(schema().safeParse(validWithItem({ max_age_days: 30, date_field: 'issue_date' })).success).toBe(true)
    expect(schema().safeParse(validWithItem({ max_age_days: null, date_field: 'Issue Date' })).success).toBe(true)
  })

  // REQUIREMENT CHANGED (spec 0452): unique names only among siblings, up to 4 levels and 50 groups.
  it('rejects empty names, duplicates among siblings (case-insensitive, trim), depth over 4 and more than 50 groups (AC-010)', () => {
    const section = (name: string, parent_key: string | null = null) => ({ key: name, server_id: null, parent_key, name, description: '' })
    expect(errorPaths(valid({ sections: [section('')] }))).toContain('sections.0.name')
    expect(errorPaths(valid({ sections: [section('Identity'), section(' identity ', null)].map((s, i) => ({ ...s, key: `k${i}` })) }))).toContain('sections.1.name')
    expect(errorPaths(valid({ sections: Array.from({ length: 51 }, (_, i) => section(`G${i}`)) }))).toContain('sections')

    const chain = (levels: number) =>
      Array.from({ length: levels }, (_, i) => section(`L${i}`, i === 0 ? null : `L${i - 1}`))
    expect(schema().safeParse(valid({ sections: chain(4), items: [] })).success).toBe(true)
    expect(errorPaths(valid({ sections: chain(5) }))).toContain('sections.4.parent_key')
  })

  it('accepts the same name under different parents (AC-010)', () => {
    const section = (key: string, name: string, parent_key: string | null) => ({ key, server_id: null, parent_key, name, description: '' })
    const sections = [section('a', 'Income', null), section('a1', '2024', 'a'), section('b', 'Property', null), section('b1', '2024', 'b')]
    expect(schema().safeParse(valid({ sections, items: [] })).success).toBe(true)
  })

  it('rejects an item without file types and duplicated file types', () => {
    expect(errorPaths(validWithItem({ allowed_file_types: [] }))).toContain('items.0.allowed_file_types')
    expect(errorPaths(validWithItem({ allowed_file_types: ['pdf', 'pdf'] }))).toContain('items.0.allowed_file_types')
  })

  it('rejects an unknown file type', () => {
    expect(errorPaths(validWithItem({ allowed_file_types: ['exe'] })).length).toBeGreaterThan(0)
  })

  it('rejects a file size above 20480 KB and accepts the limit', () => {
    expect(errorPaths(validWithItem({ max_file_size_kb: 20481 }))).toContain('items.0.max_file_size_kb')
    expect(schema().safeParse(validWithItem({ max_file_size_kb: 20480 })).success).toBe(true)
  })

  it('rejects max_age_days out of 1..3650 and accepts null', () => {
    expect(errorPaths(validWithItem({ max_age_days: 3651 }))).toContain('items.0.max_age_days')
    expect(errorPaths(validWithItem({ max_age_days: 0 }))).toContain('items.0.max_age_days')
    expect(schema().safeParse(validWithItem({ max_age_days: null })).success).toBe(true)
  })

  it('rejects more than 200 items', () => {
    const items = Array.from({ length: 201 }, () => ({ ...buildDefaultItem(), name: 'Doc' }))
    expect(errorPaths(valid({ items }))).toContain('items')
  })

  it('rejects an item without a name', () => {
    expect(errorPaths(valid())).toContain('items.0.name')
  })
})
