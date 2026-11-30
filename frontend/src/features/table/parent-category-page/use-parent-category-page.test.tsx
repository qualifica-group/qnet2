import { beforeAll, beforeEach, describe, expect, it, vi } from 'vitest'
import { renderHook } from '@testing-library/react'
import type { ReactNode } from 'react'
import { MemoryRouter } from 'react-router-dom'
import i18n from '@/i18n'
import { useLoadedNavigation } from '@/features/navigation/use-navigation'
import { useBreadcrumbTitle } from '@/routes/breadcrumb-title'
import { ATTRIBUTE_COLUMNS_FROM_FILTERS_SCOPE } from '@/features/table/use-table-config'
import { useParentCategoryPage } from '@/features/table/parent-category-page/use-parent-category-page'

vi.mock('@/features/navigation/use-navigation', () => ({ useLoadedNavigation: vi.fn() }))
vi.mock('@/routes/breadcrumb-title', () => ({ useBreadcrumbTitle: vi.fn() }))

const MENU = [
  {
    key: 'work-orders',
    label: 'navigation.workOrders',
    icon: null,
    route: '/work-orders',
    type: 'item',
    children: [
      { key: 'work-orders.parent-category.3', label: 'ISO', text: 'ISO', icon: null, route: '/work-orders?parent_category=3', type: 'item', children: [] },
    ],
  },
]

function renderAt(url: string) {
  const wrapper = ({ children }: { children: ReactNode }) => <MemoryRouter initialEntries={[url]}>{children}</MemoryRouter>
  return renderHook(() => useParentCategoryPage('/work-orders', 'navigation.workOrders', ATTRIBUTE_COLUMNS_FROM_FILTERS_SCOPE), { wrapper })
}

beforeAll(async () => {
  await i18n.changeLanguage('it')
})

beforeEach(() => {
  vi.mocked(useLoadedNavigation).mockReturnValue(MENU as ReturnType<typeof useLoadedNavigation>)
  vi.mocked(useBreadcrumbTitle).mockReset()
})

describe('useParentCategoryPage (spec 0439)', () => {
  it('keeps the plain list as it is without the param', () => {
    const { result } = renderAt('/work-orders')

    expect(result.current).toEqual({ tableKey: 'all', scope: ATTRIBUTE_COLUMNS_FROM_FILTERS_SCOPE, hiddenAdvancedFilters: undefined })
    expect(useBreadcrumbTitle).toHaveBeenLastCalledWith('/work-orders', null)
  })

  it('narrows the grid to the category branch, hides its filter and titles the page after the menu entry', () => {
    const { result } = renderAt('/work-orders?parent_category=3')

    expect(result.current).toEqual({
      tableKey: 'parent-category-3',
      scope: { productCategoryBranchId: 3 },
      hiddenAdvancedFilters: ['parent_category'],
    })
    expect(useBreadcrumbTitle).toHaveBeenLastCalledWith('/work-orders', 'Commesse · ISO')
  })

  it('ignores a value that is not a positive integer', () => {
    const { result } = renderAt('/work-orders?parent_category=abc')

    expect(result.current.tableKey).toBe('all')
  })
})
