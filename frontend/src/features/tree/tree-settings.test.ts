import { describe, expect, it } from 'vitest'
import { parseTreeSettings, selectableTreeDimensions, setTreeLevel } from '@/features/tree/tree-settings'
import { WORK_ORDER_TREE_MODULE } from '@/features/work-orders/work-order-tree-config'
import { OPPORTUNITY_TREE_MODULE } from '@/features/opportunities/opportunity-tree-config'

const DEFAULT = WORK_ORDER_TREE_MODULE.defaultSettings
const parse = (raw: string | null) => parseTreeSettings(raw, WORK_ORDER_TREE_MODULE)

describe('setTreeLevel', () => {
  it('replaces a level and drops the same dimension from the later ones', () => {
    expect(setTreeLevel(['company', 'supervisor', 'registry'], 1, 'registry')).toEqual(['company', 'registry'])
  })

  it('appends a new level', () => {
    expect(setTreeLevel(['company'], 1, 'work_phase')).toEqual(['company', 'work_phase'])
  })

  it('drops a level and the ones after it, never the first', () => {
    expect(setTreeLevel(['company', 'supervisor', 'registry'], 1, null)).toEqual(['company'])
    expect(setTreeLevel(['company', 'supervisor'], 0, null)).toEqual(['company'])
  })
})

describe('selectableTreeDimensions', () => {
  it('leaves out the dimensions of the earlier levels', () => {
    const dimensions = WORK_ORDER_TREE_MODULE.dimensions
    expect(selectableTreeDimensions(dimensions, ['company', 'supervisor'], 1)).not.toContain('company')
    expect(selectableTreeDimensions(dimensions, ['company', 'supervisor'], 1)).toContain('supervisor')
  })

  it('offers only the module levels (spec 0447)', () => {
    expect(selectableTreeDimensions(OPPORTUNITY_TREE_MODULE.dimensions, [], 0)).toContain('status')
    expect(selectableTreeDimensions(OPPORTUNITY_TREE_MODULE.dimensions, [], 0)).not.toContain('work_phase')
  })
})

describe('parseTreeSettings', () => {
  it('keeps valid stored settings', () => {
    expect(parse(JSON.stringify({ levels: ['registry', 'company'], sortField: 'mol' }))).toEqual({
      levels: ['registry', 'company'],
      sortField: 'mol',
    })
  })

  it('drops unknown or repeated levels and falls back on the default', () => {
    expect(parse(JSON.stringify({ levels: ['type', 'company', 'company'], sortField: 'x' }))).toEqual({
      levels: ['company'],
      sortField: DEFAULT.sortField,
    })
    expect(parse('not json')).toEqual(DEFAULT)
    expect(parse(null)).toEqual(DEFAULT)
  })

  it('drops a level the module does not offer (spec 0447)', () => {
    expect(parseTreeSettings(JSON.stringify({ levels: ['work_phase', 'status'], sortField: 'estimated' }), OPPORTUNITY_TREE_MODULE)).toEqual({
      levels: ['status'],
      sortField: 'estimated',
    })
  })
})
