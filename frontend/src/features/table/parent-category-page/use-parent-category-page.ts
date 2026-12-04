import { useCallback, useMemo } from 'react'
import { useNavigate, useSearchParams } from 'react-router-dom'
import { useTranslation } from 'react-i18next'
import { useQueryClient } from '@tanstack/react-query'
import { useLoadedNavigation } from '@/features/navigation/use-navigation'
import type {
  AdvancedFiltersRedirect,
  AdvancedFilterValue,
  AdvancedFilterValues,
  PageAdvancedFilter,
} from '@/features/table/advanced-filters/types'
import type { TableConfig } from '@/features/table/types'
import { tableKeys, type TableConfigScope } from '@/features/table/use-table-config'
import { useSaveTableFilters } from '@/features/table/use-table-filters'
import {
  PARENT_CATEGORY_FILTER,
  PARENT_CATEGORY_PARAM,
  findMenuEntry,
  parentCategoryRoute,
  resolveListParentCategoryPick,
  resolveParentCategoryChange,
} from '@/features/table/parent-category-page/parent-category-change'
import { useBreadcrumbTitle } from '@/routes/breadcrumb-title'

const POSITIVE_INTEGER = /^[1-9]\d*$/

/** The saved filters with the parent category set to `ids`: none clears it, so "Tutte" shows every category. */
function withParentCategory(saved: AdvancedFilterValues | null | undefined, ids: number[]): AdvancedFilterValues {
  const next = { ...saved }
  delete next[PARENT_CATEGORY_FILTER]
  return ids.length > 0 ? { ...next, [PARENT_CATEGORY_FILTER]: ids } : next
}

export interface ParentCategoryPage {
  /** Remounts the grid when the menu switches category, as a page change would. */
  tableKey: string
  /** The grid's config/rows scope: the category's branch on a category page, `fallbackScope` otherwise. */
  scope: TableConfigScope | undefined
  /** The "Categoria madre" filter showing the page's category; a change leaves the page. */
  pageAdvancedFilter: PageAdvancedFilter | undefined
  /** On "Tutte": applying one parent category that has a menu page opens that page. */
  advancedFiltersRedirect: AdvancedFiltersRedirect | undefined
}

/**
 * A list page opened from a parent category menu entry (spec 0439):
 * `?parent_category=<id>` narrows the grid to that category's branch, rows,
 * `attr.*` columns and export alike, the way the legacy "Commesse ISO" pages
 * did. The "Categoria madre" filter shows that category; changing it opens
 * the chosen category's menu page or "Tutte" (`resolveParentCategoryChange`),
 * the latter with the choice saved as its filter. The title becomes
 * "<list> · <category>", the category name taken from the menu entry.
 * On "Tutte", applying the filter on one category with a menu page opens
 * that page instead (`resolveListParentCategoryPick`).
 */
export function useParentCategoryPage(
  listRoute: string,
  listLabelKey: string,
  domain: string,
  fallbackScope?: TableConfigScope,
): ParentCategoryPage {
  const { t } = useTranslation()
  const navigate = useNavigate()
  const queryClient = useQueryClient()
  const [searchParams] = useSearchParams()
  const menu = useLoadedNavigation()
  const raw = searchParams.get(PARENT_CATEGORY_PARAM)
  const categoryId = raw !== null && POSITIVE_INTEGER.test(raw) ? Number(raw) : null
  const categoryName = categoryId === null ? null : (findMenuEntry(menu, parentCategoryRoute(listRoute, categoryId))?.text ?? null)

  useBreadcrumbTitle(
    listRoute,
    categoryName === null ? null : t('navigation.parentCategoryPageTitle', { list: t(listLabelKey), category: categoryName }),
  )

  const scope = useMemo(
    () => (categoryId === null ? fallbackScope : { productCategoryBranchId: categoryId }),
    [categoryId, fallbackScope],
  )
  const { mutate: saveFilters } = useSaveTableFilters(domain, scope)

  const handleChange = useCallback(
    (value: AdvancedFilterValue) => {
      if (categoryId === null) {
        return
      }
      // Step 1: where the new choice leads
      const change = resolveParentCategoryChange(value, categoryId, listRoute, menu)
      if (change === null) {
        return
      }
      if (change.kind === 'page') {
        navigate(change.route)
        return
      }
      // Step 2: "Tutte" reads the saved filters, so save the choice there first
      const saved = queryClient.getQueryData<TableConfig>(tableKeys.config(domain, scope))?.appliedAdvancedFilters
      saveFilters(
        { advancedFilters: withParentCategory(saved, change.parentCategoryIds) },
        { onSuccess: () => navigate(listRoute) },
      )
    },
    [categoryId, listRoute, menu, navigate, queryClient, domain, scope, saveFilters],
  )

  const handleListApply = useCallback<AdvancedFiltersRedirect>(
    (next, previous) => {
      // Step 1: one newly picked category with its menu page
      const route = resolveListParentCategoryPick(next[PARENT_CATEGORY_FILTER] ?? null, previous[PARENT_CATEGORY_FILTER] ?? null, listRoute, menu)
      if (route === null) {
        return false
      }
      // Step 2: the menu page reads the same saved filters, so the other ones go along; "Tutte" keeps its category
      const kept = previous[PARENT_CATEGORY_FILTER]
      const others = { ...next }
      delete others[PARENT_CATEGORY_FILTER]
      saveFilters(
        { advancedFilters: kept === undefined ? others : { ...others, [PARENT_CATEGORY_FILTER]: kept } },
        { onSuccess: () => navigate(route) },
      )
      return true
    },
    [listRoute, menu, navigate, saveFilters],
  )

  const pageAdvancedFilter = useMemo(
    () => (categoryId === null ? undefined : { name: PARENT_CATEGORY_FILTER, value: [categoryId], onChange: handleChange }),
    [categoryId, handleChange],
  )

  return {
    tableKey: categoryId === null ? 'all' : `parent-category-${categoryId}`,
    scope,
    pageAdvancedFilter,
    advancedFiltersRedirect: categoryId === null ? handleListApply : undefined,
  }
}
