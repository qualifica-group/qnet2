import type { AdvancedFilterValue } from '@/features/table/advanced-filters/types'
import type { NavigationItem } from '@/features/navigation/types'

/** The list page's URL param naming the parent category (backend `ParentCategoryMenuItems::ROUTE_PARAM`). */
export const PARENT_CATEGORY_PARAM = 'parent_category'

/** The list pages' "Categoria madre" filter (backend `PresetListFilters::PARENT_CATEGORY`). */
export const PARENT_CATEGORY_FILTER = 'parent_category'

/** The "Tutte" choice of the parent category picker (backend `ProductCategoryForSelectResolver::ALL_ROOTS_ID`). */
const ALL_ROOTS_ID = 0

/** Where a change of the "Categoria madre" filter on a category page leads. */
export type ParentCategoryChange =
  /** The menu page of another category. */
  | { kind: 'page'; route: string }
  /** The "Tutte" page, its saved filter set to these categories (none = every category). */
  | { kind: 'list'; parentCategoryIds: number[] }

export function parentCategoryRoute(listRoute: string, categoryId: number): string {
  return `${listRoute}?${PARENT_CATEGORY_PARAM}=${categoryId}`
}

/** The menu entry opening `route`, searched through the whole tree. */
export function findMenuEntry(items: NavigationItem[] | undefined, route: string): NavigationItem | null {
  for (const item of items ?? []) {
    if (item.route === route) {
      return item
    }
    const nested = findMenuEntry(item.children, route)
    if (nested !== null) {
      return nested
    }
  }
  return null
}

function toIds(value: AdvancedFilterValue): number[] {
  const values = Array.isArray(value) ? value : value === null ? [] : [value]
  return values.map(Number).filter((id) => Number.isInteger(id) && id >= ALL_ROOTS_ID)
}

/**
 * The filter shows the page's own category (user request 2026-11-30). The page holds one category, so picking
 * another one switches to it: its menu page when it has one, otherwise "Tutte" filtered on it. Emptying the filter or
 * picking "Tutte" opens "Tutte" on every category; several picked at once open "Tutte" on all of them. Null when only
 * the page's own category is left.
 */
export function resolveParentCategoryChange(
  value: AdvancedFilterValue,
  pageCategoryId: number,
  listRoute: string,
  menu: NavigationItem[] | undefined,
): ParentCategoryChange | null {
  const picked = toIds(value)
  if (picked.length === 0 || picked.includes(ALL_ROOTS_ID)) {
    return { kind: 'list', parentCategoryIds: [] }
  }

  const others = picked.filter((id) => id !== pageCategoryId)
  if (others.length === 0) {
    return null
  }
  if (others.length > 1) {
    return { kind: 'list', parentCategoryIds: picked }
  }

  const route = parentCategoryRoute(listRoute, others[0])
  return findMenuEntry(menu, route) === null ? { kind: 'list', parentCategoryIds: others } : { kind: 'page', route }
}

/**
 * On "Tutte", the menu page of the one parent category the filter is set to (user request 2026-12-04): that page
 * shows the category's own columns. Null when the category did not change (another filter was applied), when none,
 * "Tutte" or several are picked, or when the category has no menu entry: "Tutte" then filters as usual.
 */
export function resolveListParentCategoryPick(
  value: AdvancedFilterValue,
  previous: AdvancedFilterValue,
  listRoute: string,
  menu: NavigationItem[] | undefined,
): string | null {
  const picked = toIds(value)
  if (picked.length !== 1 || picked[0] === ALL_ROOTS_ID) {
    return null
  }
  const before = toIds(previous)
  if (before.length === 1 && before[0] === picked[0]) {
    return null
  }

  const route = parentCategoryRoute(listRoute, picked[0])
  return findMenuEntry(menu, route) === null ? null : route
}
