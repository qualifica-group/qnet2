import { beforeAll, beforeEach, describe, expect, it, vi } from 'vitest'
import { forwardRef, useImperativeHandle } from 'react'
import { render, screen } from '@testing-library/react'
import { MemoryRouter } from 'react-router-dom'
import { QueryClient, QueryClientProvider } from '@tanstack/react-query'
import i18n from '@/i18n'
import ProjectWorkOrdersPage from '@/pages/project-work-orders-page'
import { WorkOrdersTable } from '@/features/work-orders/work-orders-table'

/**
 * Spec 0359 D-1/D-2: "Commesse" sends `workOrderType: 'processing'` (back again, user decision 2026-11-25), "Commesse di Progetto"
 * mounts the `project-work-orders` domain with no row scope. Neither page has the category strip. Grid and row actions are stubbed.
 * REQUIREMENT CHANGED (2026-12-09): "Commesse di Progetto" is the "Commesse" page (flexible-field columns, parent category pages).
 */
vi.mock('@/components/page-header', () => ({ PageHeader: () => <div /> }))
/** The permissions the stubbed `<Can>` grants. */
const granted = vi.hoisted(() => new Set<string>())
vi.mock('@/features/auth/can', () => ({
  Can: ({ permission, children, fallback }: { permission: string; children: React.ReactNode; fallback?: React.ReactNode }) => (
    <>{granted.has(permission) ? children : fallback}</>
  ),
}))
// The integrations' export entries (spec 0456) need auth and the active integrations: out of scope here.
vi.mock('@/integrations/use-integration-work-order-export-menu', () => ({ useIntegrationWorkOrderExportMenu: () => undefined }))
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

beforeEach(() => {
  granted.clear()
  granted.add('project-work-orders.viewAny')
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
  // REQUIREMENT CHANGED (2026-11-25): "Commesse" lists processing work orders only, project ones are in their own module.
  it('"Commesse" narrows the work-orders grid to processing work orders, without the category strip', () => {
    renderPage(<WorkOrdersTable />)

    expect(screen.getByRole('region', { name: 'table-work-orders-processing' })).toBeInTheDocument()
    expect(screen.getByText('attr-columns-from-filters')).toBeInTheDocument()
    expect(screen.queryByRole('tablist')).not.toBeInTheDocument()
  })

  // REQUIREMENT CHANGED (2026-11-30): the page's "Categoria madre" filter is shown, set to the page's category.
  it('"Commesse" opened from a parent category menu entry is narrowed to that category, its filter showing it (spec 0439)', () => {
    renderPage(<WorkOrdersTable />, '/work-orders?parent_category=3')

    expect(screen.getByText('branch-3')).toBeInTheDocument()
    expect(screen.getByText('page-filter-parent_category-[3]')).toBeInTheDocument()
  })

  it('"Commesse di Progetto" mounts the project-work-orders grid, unscoped, with the Commesse flexible-field columns', () => {
    renderPage(<ProjectWorkOrdersPage />, '/project-work-orders')

    expect(screen.getByRole('region', { name: 'table-project-work-orders-unscoped' })).toBeInTheDocument()
    expect(screen.getByText('attr-columns-from-filters')).toBeInTheDocument()
    expect(screen.queryByRole('tablist')).not.toBeInTheDocument()
  })

  it('"Commesse di Progetto" opened from a parent category menu entry is narrowed to that category, as "Commesse"', () => {
    renderPage(<ProjectWorkOrdersPage />, '/project-work-orders?parent_category=3')

    expect(screen.getByText('branch-3')).toBeInTheDocument()
    expect(screen.getByText('page-filter-parent_category-[3]')).toBeInTheDocument()
  })

  it('"Commesse di Progetto" needs its own project-work-orders.viewAny, not the "Commesse" one (2026-11-25)', () => {
    granted.clear()
    granted.add('work-orders.viewAny')
    renderPage(<ProjectWorkOrdersPage />, '/project-work-orders')

    expect(screen.queryByRole('region')).not.toBeInTheDocument()
    expect(screen.getByText(i18n.t('workOrders.forbidden'))).toBeInTheDocument()
  })
})
