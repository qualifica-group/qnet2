import { beforeAll, beforeEach, describe, expect, it, vi } from 'vitest'
import { act, renderHook } from '@testing-library/react'
import type { ReactNode } from 'react'
import { MemoryRouter, useLocation } from 'react-router-dom'
import { QueryClient, QueryClientProvider } from '@tanstack/react-query'
import i18n from '@/i18n'
import { useLoadedNavigation } from '@/features/navigation/use-navigation'
import { useBreadcrumbTitle } from '@/routes/breadcrumb-title'
import { useSaveTableFilters } from '@/features/table/use-table-filters'
import { ATTRIBUTE_COLUMNS_FROM_FILTERS_SCOPE, tableKeys } from '@/features/table/use-table-config'
import { useParentCategoryPage } from '@/features/table/parent-category-page/use-parent-category-page'

vi.mock('@/features/navigation/use-navigation', () => ({ useLoadedNavigation: vi.fn() }))
vi.mock('@/routes/breadcrumb-title', () => ({ useBreadcrumbTitle: vi.fn() }))
vi.mock('@/features/table/use-table-filters', () => ({ useSaveTableFilters: vi.fn() }))

const MENU = [
  {
    key: 'work-orders',
    label: 'navigation.workOrders',
    icon: null,
    route: '/work-orders',
    type: 'item',
    children: [
      { key: 'work-orders.parent-category.3', label: 'ISO', text: 'ISO', icon: null, route: '/work-orders?parent_category=3', type: 'item', children: [] },
      { key: 'work-orders.parent-category.5', label: 'SOA', text: 'SOA', icon: null, route: '/work-orders?parent_category=5', type: 'item', children: [] },
    ],
  },
]

const saveFilters = vi.fn()

function renderAt(url: string, queryClient = new QueryClient()) {
  const wrapper = ({ children }: { children: ReactNode }) => (
    <QueryClientProvider client={queryClient}>
      <MemoryRouter initialEntries={[url]}>{children}</MemoryRouter>
    </QueryClientProvider>
  )
  return renderHook(
    () => ({
      page: useParentCategoryPage('/work-orders', 'navigation.workOrders', 'work-orders', ATTRIBUTE_COLUMNS_FROM_FILTERS_SCOPE),
      location: useLocation(),
    }),
    { wrapper },
  )
}

beforeAll(async () => {
  await i18n.changeLanguage('it')
})

beforeEach(() => {
  vi.mocked(useLoadedNavigation).mockReturnValue(MENU as ReturnType<typeof useLoadedNavigation>)
  vi.mocked(useBreadcrumbTitle).mockReset()
  saveFilters.mockReset()
  vi.mocked(useSaveTableFilters).mockReturnValue({ mutate: saveFilters } as unknown as ReturnType<typeof useSaveTableFilters>)
})

describe('useParentCategoryPage (spec 0439)', () => {
  // REQUIREMENT CHANGED (2026-12-04): "Tutte" also gets the redirect to a parent category's menu page.
  it('keeps the plain list as it is without the param', () => {
    const { result } = renderAt('/work-orders')

    expect(result.current.page).toEqual({
      tableKey: 'all',
      scope: ATTRIBUTE_COLUMNS_FROM_FILTERS_SCOPE,
      pageAdvancedFilter: undefined,
      advancedFiltersRedirect: expect.any(Function),
    })
    expect(useBreadcrumbTitle).toHaveBeenLastCalledWith('/work-orders', null)
  })

  // REQUIREMENT CHANGED (2026-11-30): the "Categoria madre" filter is shown, set to the page's category.
  it('narrows the grid to the category branch, shows its filter on it and titles the page after the menu entry', () => {
    const { result } = renderAt('/work-orders?parent_category=3')

    expect(result.current.page.tableKey).toBe('parent-category-3')
    expect(result.current.page.scope).toEqual({ productCategoryBranchId: 3 })
    expect(result.current.page.pageAdvancedFilter).toMatchObject({ name: 'parent_category', value: [3] })
    expect(useBreadcrumbTitle).toHaveBeenLastCalledWith('/work-orders', 'Commesse · ISO')
  })

  it('ignores a value that is not a positive integer', () => {
    const { result } = renderAt('/work-orders?parent_category=abc')

    expect(result.current.page.tableKey).toBe('all')
  })

  it('opens the menu page of the category picked in the filter, saving nothing', () => {
    const { result } = renderAt('/work-orders?parent_category=3')

    act(() => result.current.page.pageAdvancedFilter?.onChange([3, 5]))

    expect(result.current.location.search).toBe('?parent_category=5')
    expect(saveFilters).not.toHaveBeenCalled()
  })

  it('saves a category with no menu page as the "Tutte" filter, keeping the other saved filters, then opens "Tutte"', () => {
    const queryClient = new QueryClient()
    queryClient.setQueryData(tableKeys.config('work-orders', { productCategoryBranchId: 3 }), {
      appliedAdvancedFilters: { parent_category: [5], status: ['open'] },
    })
    const { result } = renderAt('/work-orders?parent_category=3', queryClient)

    act(() => result.current.page.pageAdvancedFilter?.onChange([3, 9]))

    expect(saveFilters).toHaveBeenCalledWith(
      { advancedFilters: { status: ['open'], parent_category: [9] } },
      expect.objectContaining({ onSuccess: expect.any(Function) }),
    )
    expect(result.current.location.search).toBe('?parent_category=3')

    act(() => saveFilters.mock.calls[0][1].onSuccess())

    expect(result.current.location.pathname).toBe('/work-orders')
    expect(result.current.location.search).toBe('')
  })

  it('clears the saved category when the filter is emptied, so "Tutte" shows every category', () => {
    const queryClient = new QueryClient()
    queryClient.setQueryData(tableKeys.config('work-orders', { productCategoryBranchId: 3 }), {
      appliedAdvancedFilters: { parent_category: [5] },
    })
    const { result } = renderAt('/work-orders?parent_category=3', queryClient)

    act(() => result.current.page.pageAdvancedFilter?.onChange([]))

    expect(saveFilters).toHaveBeenCalledWith({ advancedFilters: {} }, expect.anything())
  })

  it('opens the menu page of the one category applied on "Tutte", saving the other filters and keeping its own category', () => {
    const { result } = renderAt('/work-orders')

    let left = false
    act(() => {
      left = result.current.page.advancedFiltersRedirect?.({ parent_category: [5], status: ['open'] }, { parent_category: [3, 5] }) ?? false
    })

    expect(left).toBe(true)
    expect(saveFilters).toHaveBeenCalledWith(
      { advancedFilters: { status: ['open'], parent_category: [3, 5] } },
      expect.objectContaining({ onSuccess: expect.any(Function) }),
    )

    act(() => saveFilters.mock.calls[0][1].onSuccess())

    expect(result.current.location.search).toBe('?parent_category=5')
  })

  it('lets "Tutte" filter as usual on several categories or one with no menu page', () => {
    const { result } = renderAt('/work-orders')

    expect(result.current.page.advancedFiltersRedirect?.({ parent_category: [3, 5] }, {})).toBe(false)
    expect(result.current.page.advancedFiltersRedirect?.({ parent_category: [9] }, {})).toBe(false)
    expect(saveFilters).not.toHaveBeenCalled()
  })

  it('has no redirect on a category page', () => {
    const { result } = renderAt('/work-orders?parent_category=3')

    expect(result.current.page.advancedFiltersRedirect).toBeUndefined()
  })
})
