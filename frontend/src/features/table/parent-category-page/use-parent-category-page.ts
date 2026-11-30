import { useMemo } from 'react'
import { useSearchParams } from 'react-router-dom'
import { useTranslation } from 'react-i18next'
import { useLoadedNavigation } from '@/features/navigation/use-navigation'
import type { NavigationItem } from '@/features/navigation/types'
import type { TableConfigScope } from '@/features/table/use-table-config'
import { useBreadcrumbTitle } from '@/routes/breadcrumb-title'

/** The list page's URL param naming the parent category (backend `ParentCategoryMenuItems::ROUTE_PARAM`). */
export const PARENT_CATEGORY_PARAM = 'parent_category'

/** The page fixes the category itself, so its own "Categoria madre" filter would only contradict it. */
const PARENT_CATEGORY_PAGE_HIDDEN_FILTERS: readonly string[] = ['parent_category']

const POSITIVE_INTEGER = /^[1-9]\d*$/

/** The text of the menu entry opening `route`, searched through the whole tree. */
function menuEntryText(items: NavigationItem[] | undefined, route: string): string | null {
  for (const item of items ?? []) {
    if (item.route === route) {
      return item.text ?? null
    }
    const nested = menuEntryText(item.children, route)
    if (nested !== null) {
      return nested
    }
  }
  return null
}

export interface ParentCategoryPage {
  /** Remounts the grid when the menu switches category, as a page change would. */
  tableKey: string
  /** The grid's config/rows scope: the category's branch on a category page, `fallbackScope` otherwise. */
  scope: TableConfigScope | undefined
  hiddenAdvancedFilters: readonly string[] | undefined
}

/**
 * A list page opened from a parent category menu entry (spec 0439):
 * `?parent_category=<id>` narrows the grid to that category's branch, rows,
 * `attr.*` columns and export alike, the way the legacy "Commesse ISO" pages
 * did, while the saved filters of the plain list stay untouched. The title
 * becomes "<list> · <category>", the category name taken from the menu entry.
 */
export function useParentCategoryPage(listRoute: string, listLabelKey: string, fallbackScope?: TableConfigScope): ParentCategoryPage {
  const { t } = useTranslation()
  const [searchParams] = useSearchParams()
  const menu = useLoadedNavigation()
  const raw = searchParams.get(PARENT_CATEGORY_PARAM)
  const categoryId = raw !== null && POSITIVE_INTEGER.test(raw) ? Number(raw) : null
  const categoryName = categoryId === null ? null : menuEntryText(menu, `${listRoute}?${PARENT_CATEGORY_PARAM}=${categoryId}`)

  useBreadcrumbTitle(
    listRoute,
    categoryName === null ? null : t('navigation.parentCategoryPageTitle', { list: t(listLabelKey), category: categoryName }),
  )

  return useMemo(
    () =>
      categoryId === null
        ? { tableKey: 'all', scope: fallbackScope, hiddenAdvancedFilters: undefined }
        : {
            tableKey: `parent-category-${categoryId}`,
            scope: { productCategoryBranchId: categoryId },
            hiddenAdvancedFilters: PARENT_CATEGORY_PAGE_HIDDEN_FILTERS,
          },
    [categoryId, fallbackScope],
  )
}
