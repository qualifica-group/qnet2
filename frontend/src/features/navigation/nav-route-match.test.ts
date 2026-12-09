import { describe, expect, it } from 'vitest'
import type { TFunction } from 'i18next'
import {
  hasActiveNavDescendant,
  isNavItemActive,
  isNavItemHighlighted,
  isNavItemHighlightedAmong,
  navLabel,
} from '@/features/navigation/nav-route-match'
import type { NavigationItem } from '@/features/navigation/types'

function item(overrides: Partial<NavigationItem>): NavigationItem {
  return { key: 'k', label: 'navigation.workOrders', icon: null, route: null, type: 'item', children: [], ...overrides }
}

const ALL = item({ key: 'work-orders.parent-category.all', label: 'navigation.allParentCategories', route: '/work-orders' })
const ISO = item({ key: 'work-orders.parent-category.3', label: 'ISO', text: 'ISO', route: '/work-orders?parent_category=3' })
const SOA = item({ key: 'work-orders.parent-category.5', label: 'SOA', text: 'SOA', route: '/work-orders?parent_category=5' })
const WORK_ORDERS = item({ key: 'work-orders', route: '/work-orders', children: [ALL, ISO, SOA] })

describe('navLabel (spec 0439)', () => {
  const t = ((key: string) => `t:${key}`) as unknown as TFunction

  it('shows a data label as is and translates the others', () => {
    expect(navLabel(ISO, t)).toBe('ISO')
    expect(navLabel(WORK_ORDERS, t)).toBe('t:navigation.workOrders')
  })
})

describe('menu entry matching (spec 0439)', () => {
  it('matches a parent category entry on its path and query only', () => {
    expect(isNavItemActive(ISO, { pathname: '/work-orders', search: '?parent_category=3' })).toBe(true)
    expect(isNavItemActive(ISO, { pathname: '/work-orders', search: '?parent_category=3&x=1' })).toBe(true)
    expect(isNavItemActive(ISO, { pathname: '/work-orders', search: '?parent_category=5' })).toBe(false)
    expect(isNavItemActive(ISO, { pathname: '/work-orders', search: '' })).toBe(false)
    expect(isNavItemActive(ISO, { pathname: '/quotes', search: '?parent_category=3' })).toBe(false)
  })

  it('keeps matching a plain entry on its path and the pages under it', () => {
    expect(isNavItemActive(WORK_ORDERS, { pathname: '/work-orders', search: '' })).toBe(true)
    expect(isNavItemActive(WORK_ORDERS, { pathname: '/work-orders/12', search: '' })).toBe(true)
    expect(isNavItemActive(WORK_ORDERS, { pathname: '/work-orders-old', search: '' })).toBe(false)
  })

  it('highlights "Tutte" on the whole list and the category entry on its page, never both', () => {
    const whole = { pathname: '/work-orders', search: '' }
    const iso = { pathname: '/work-orders', search: '?parent_category=3' }

    expect(isNavItemHighlightedAmong(ALL, WORK_ORDERS.children, whole)).toBe(true)
    expect(isNavItemHighlightedAmong(ISO, WORK_ORDERS.children, whole)).toBe(false)
    expect(isNavItemHighlightedAmong(ALL, WORK_ORDERS.children, iso)).toBe(false)
    expect(isNavItemHighlightedAmong(ISO, WORK_ORDERS.children, iso)).toBe(true)
  })

  it('leaves the list entry itself unhighlighted while a sub-entry is, keeping its group open', () => {
    expect(isNavItemHighlighted(WORK_ORDERS, { pathname: '/work-orders', search: '' })).toBe(false)
    expect(isNavItemHighlighted(WORK_ORDERS, { pathname: '/work-orders', search: '?parent_category=3' })).toBe(false)
    expect(hasActiveNavDescendant(WORK_ORDERS, { pathname: '/work-orders', search: '?parent_category=3' })).toBe(true)
    expect(isNavItemHighlighted(item({ route: '/work-orders' }), { pathname: '/work-orders', search: '' })).toBe(true)
  })
})
