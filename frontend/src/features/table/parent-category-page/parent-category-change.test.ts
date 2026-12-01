import { describe, expect, it } from 'vitest'
import type { NavigationItem } from '@/features/navigation/types'
import { resolveParentCategoryChange } from '@/features/table/parent-category-page/parent-category-change'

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
