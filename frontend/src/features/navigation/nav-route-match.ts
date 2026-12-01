import type { TFunction } from 'i18next'
import type { NavigationItem } from '@/features/navigation/types'

/** The current location as the menu compares it: the path without the app prefix, and the query string. */
export interface NavLocation {
  pathname: string
  search: string
}

/** What an entry shows: its own text when it is data (a category name, spec 0439), otherwise its i18n label. */
export function navLabel(item: NavigationItem, t: TFunction): string {
  return item.text ?? t(item.label)
}

/** Every param of the entry's query has the same value in the current query string. */
function matchesQuery(routeQuery: string, search: string): boolean {
  const current = new URLSearchParams(search)
  return [...new URLSearchParams(routeQuery)].every(([name, value]) => current.get(name) === value)
}

/**
 * An entry with a query (a parent category page, spec 0439) matches its path
 * with that query; any other entry matches its path and the pages under it.
 */
export function isNavItemActive(item: NavigationItem, location: NavLocation): boolean {
  if (!item.route) {
    return false
  }
  const [path, query] = item.route.split('?')
  if (query !== undefined) {
    return location.pathname === path && matchesQuery(query, location.search)
  }
  return location.pathname === path || location.pathname.startsWith(`${path}/`)
}

/** Keeps a group expanded when any descendant (not just a direct child) matches the current route. */
export function hasActiveNavDescendant(item: NavigationItem, location: NavLocation): boolean {
  return item.children.some((child) => isNavItemActive(child, location) || hasActiveNavDescendant(child, location))
}

/**
 * Whether an entry among `siblings` is the highlighted one: an entry without a
 * query (the "Tutte" of a list) yields to a sibling whose query matches
 * ("ISO", same path), spec 0439.
 */
export function isNavItemHighlightedAmong(item: NavigationItem, siblings: NavigationItem[], location: NavLocation): boolean {
  return (
    isNavItemActive(item, location) &&
    (item.route?.includes('?') === true ||
      !siblings.some((sibling) => sibling.route?.includes('?') === true && isNavItemActive(sibling, location)))
  )
}

/**
 * Whether the entry itself is highlighted: not while one of its sub-entries
 * is (a list page under its "Tutte" or one of its parent category entries).
 */
export function isNavItemHighlighted(item: NavigationItem, location: NavLocation): boolean {
  return (
    isNavItemActive(item, location) &&
    !item.children.some((child) => isNavItemHighlightedAmong(child, item.children, location))
  )
}
