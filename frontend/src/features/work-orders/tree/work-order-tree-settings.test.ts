import { describe, expect, it } from 'vitest'
import {
  DEFAULT_WORK_ORDER_TREE_SETTINGS,
  parseWorkOrderTreeSettings,
  selectableTreeDimensions,
  setTreeLevel,
} from '@/features/work-orders/tree/work-order-tree-settings'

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
    expect(selectableTreeDimensions(['company', 'supervisor'], 1)).not.toContain('company')
    expect(selectableTreeDimensions(['company', 'supervisor'], 1)).toContain('supervisor')
  })
})

describe('parseWorkOrderTreeSettings', () => {
  it('keeps valid stored settings', () => {
    expect(parseWorkOrderTreeSettings(JSON.stringify({ levels: ['registry', 'company'], sortField: 'mol' }))).toEqual({
      levels: ['registry', 'company'],
      sortField: 'mol',
    })
  })

  it('drops unknown or repeated levels and falls back on the default', () => {
    expect(parseWorkOrderTreeSettings(JSON.stringify({ levels: ['type', 'company', 'company'], sortField: 'x' }))).toEqual({
      levels: ['company'],
      sortField: DEFAULT_WORK_ORDER_TREE_SETTINGS.sortField,
    })
    expect(parseWorkOrderTreeSettings('not json')).toEqual(DEFAULT_WORK_ORDER_TREE_SETTINGS)
    expect(parseWorkOrderTreeSettings(null)).toEqual(DEFAULT_WORK_ORDER_TREE_SETTINGS)
  })
})
