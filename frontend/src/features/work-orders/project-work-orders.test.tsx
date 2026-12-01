import { beforeAll, describe, expect, it, vi } from 'vitest'
import { forwardRef, useImperativeHandle } from 'react'
import { render, screen } from '@testing-library/react'
import { MemoryRouter } from 'react-router-dom'
import { QueryClient, QueryClientProvider } from '@tanstack/react-query'
import i18n from '@/i18n'
import ProjectWorkOrdersPage from '@/pages/project-work-orders-page'
import { WorkOrdersTable } from '@/features/work-orders/work-orders-table'

/**
 * Spec 0359 D-1: "Commesse" lists every work order type (no row scope, user decision 2026-11-17), "Commesse di Progetto" mounts the
 * `project-work-orders` domain with no row scope. Neither page has the category strip. Grid and row actions are stubbed.
 */
vi.mock('@/components/page-header', () => ({ PageHeader: () => <div /> }))
vi.mock('@/features/auth/can', () => ({ Can: ({ children }: { children: React.ReactNode }) => <>{children}</> }))
vi.mock('@/features/work-orders/use-work-order-row-actions', () => ({
  useWorkOrderRowActions: () => ({
    handleAction: vi.fn(),
    resolveActionHref: vi.fn(),
    iconMap: {},
    renderers: {},
    sheet: null,
    dialogs: null,
  }),
}))

vi.mock('@/features/table/table-view', () => ({
  TableView: forwardRef<
    { refresh: () => void },
    {
      domain: string
      rowScope?: { workOrderType?: string }
      scope?: { attributeColumnsFromFilters?: boolean; productCategoryBranchId?: number }
      pageAdvancedFilter?: { name: string; value: unknown }
    }
  >(
    function TableViewStub({ domain, rowScope, scope, pageAdvancedFilter }, ref) {
      useImperativeHandle(ref, () => ({ refresh: vi.fn() }))
      return (
        <div role="region" aria-label={`table-${domain}-${rowScope?.workOrderType ?? 'unscoped'}`}>
          <p>{scope?.attributeColumnsFromFilters ? 'attr-columns-from-filters' : 'no-attr-columns'}</p>
          {scope?.productCategoryBranchId ? <p>{`branch-${scope.productCategoryBranchId}`}</p> : null}
          {pageAdvancedFilter ? <p>{`page-filter-${pageAdvancedFilter.name}-${JSON.stringify(pageAdvancedFilter.value)}`}</p> : null}
        </div>
      )
    },
  ),
}))

beforeAll(async () => {
  await i18n.changeLanguage('en')
})

/** The menu query the page titles itself from (spec 0439) needs a client; nothing is fetched. */
function renderPage(page: React.ReactNode, url = '/work-orders') {
  return render(
    <QueryClientProvider client={new QueryClient()}>
      <MemoryRouter initialEntries={[url]}>{page}</MemoryRouter>
    </QueryClientProvider>,
  )
}

describe('work orders pages (spec 0359)', () => {
  it('"Commesse" mounts the work-orders grid unscoped (processing and project), without the category strip', () => {
    renderPage(<WorkOrdersTable />)

    expect(screen.getByRole('region', { name: 'table-work-orders-unscoped' })).toBeInTheDocument()
    expect(screen.getByText('attr-columns-from-filters')).toBeInTheDocument()
    expect(screen.queryByRole('tablist')).not.toBeInTheDocument()
  })

  // REQUIREMENT CHANGED (2026-11-30): the page's "Categoria madre" filter is shown, set to the page's category.
  it('"Commesse" opened from a parent category menu entry is narrowed to that category, its filter showing it (spec 0439)', () => {
    renderPage(<WorkOrdersTable />, '/work-orders?parent_category=3')

    expect(screen.getByText('branch-3')).toBeInTheDocument()
    expect(screen.getByText('page-filter-parent_category-[3]')).toBeInTheDocument()
  })

  it('"Commesse di Progetto" mounts the project-work-orders grid, unscoped and without the category strip', () => {
    render(
      <MemoryRouter>
        <ProjectWorkOrdersPage />
      </MemoryRouter>,
    )

    expect(screen.getByRole('region', { name: 'table-project-work-orders-unscoped' })).toBeInTheDocument()
    expect(screen.getByText('no-attr-columns')).toBeInTheDocument()
    expect(screen.queryByRole('tablist')).not.toBeInTheDocument()
  })
})
