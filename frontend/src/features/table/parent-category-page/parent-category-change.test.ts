import { describe, expect, it } from 'vitest'
import type { NavigationItem } from '@/features/navigation/types'
import { resolveListParentCategoryPick, resolveParentCategoryChange } from '@/features/table/parent-category-page/parent-category-change'

function entry(route: string, children: NavigationItem[] = []): NavigationItem {
  return { key: route, label: route, icon: null, route, type: 'item', children } as NavigationItem
}

const MENU = [
  entry('/work-orders', [entry('/work-orders'), entry('/work-orders?parent_category=3'), entry('/work-orders?parent_category=5')]),
]

function change(value: Parameters<typeof resolveParentCategoryChange>[0]) {
  return resolveParentCategoryChange(value, 3, '/work-orders', MENU)
}

describe('resolveParentCategoryChange (user request 2026-11-30)', () => {
  it('opens the menu page of another category picked on the page', () => {
    expect(change([3, 5])).toEqual({ kind: 'page', route: '/work-orders?parent_category=5' })
    expect(change([5])).toEqual({ kind: 'page', route: '/work-orders?parent_category=5' })
  })

  it('opens "Tutte" filtered on a category that has no menu entry', () => {
    expect(change([3, 9])).toEqual({ kind: 'list', parentCategoryIds: [9] })
  })

  it('opens "Tutte" on every category when the filter is emptied or "Tutte" is picked', () => {
    expect(change([])).toEqual({ kind: 'list', parentCategoryIds: [] })
    expect(change(null)).toEqual({ kind: 'list', parentCategoryIds: [] })
    expect(change([3, 0])).toEqual({ kind: 'list', parentCategoryIds: [] })
  })

  it('opens "Tutte" on all the categories picked at once', () => {
    expect(change([3, 5, 9])).toEqual({ kind: 'list', parentCategoryIds: [3, 5, 9] })
  })

  it('stays when only the page category is left', () => {
    expect(change([3])).toBeNull()
    expect(change(['3'])).toBeNull()
  })
})

describe('resolveListParentCategoryPick (user request 2026-12-04)', () => {
  function pick(value: Parameters<typeof resolveListParentCategoryPick>[0], previous: Parameters<typeof resolveListParentCategoryPick>[1] = null) {
    return resolveListParentCategoryPick(value, previous, '/work-orders', MENU)
  }

  it('opens the menu page of the one category picked on "Tutte"', () => {
    expect(pick([3])).toBe('/work-orders?parent_category=3')
    expect(pick(['5'], [3, 5])).toBe('/work-orders?parent_category=5')
  })

  it('stays on "Tutte" for none, "Tutte" or several categories', () => {
    expect(pick([])).toBeNull()
    expect(pick(null)).toBeNull()
    expect(pick([0])).toBeNull()
    expect(pick([3, 5])).toBeNull()
  })

  it('stays on "Tutte" for a category with no menu entry', () => {
    expect(pick([9])).toBeNull()
  })

  it('stays when the category did not change, another filter being applied', () => {
    expect(pick([3], [3])).toBeNull()
  })
})
