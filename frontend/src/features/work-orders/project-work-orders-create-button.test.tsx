import { beforeAll, beforeEach, describe, expect, it, vi } from 'vitest'
import { forwardRef, useImperativeHandle, type ReactNode } from 'react'
import { render, screen } from '@testing-library/react'
import { MemoryRouter } from 'react-router-dom'
import { QueryClient, QueryClientProvider } from '@tanstack/react-query'
import i18n from '@/i18n'
import { ProjectWorkOrdersTable } from '@/features/work-orders/project-work-orders-table'
import { WorkOrdersTable } from '@/features/work-orders/work-orders-table'

/**
 * Spec 0431: "Commesse di Progetto" creates a project work order born without
 * an offer, gated by `project-work-orders.create` (REQUIREMENT CHANGED
 * 2026-12-09, it was `work-orders.create`); "Commesse" never offers a create.
 * Both pages have the work-phase tabs (user request 2026-12-09).
 * Grid, row actions and work-phase tabs are stubbed.
 */
vi.mock('@/components/page-header', () => ({
  PageHeader: ({ actions }: { actions?: ReactNode }) => <div>{actions}</div>,
}))
const granted = vi.hoisted(() => new Set<string>())
vi.mock('@/features/auth/can', () => ({
  Can: ({ permission, children }: { permission: string; children: ReactNode }) => (
    <>{granted.has(permission) ? children : null}</>
  ),
}))
vi.mock('@/features/work-orders/work-phase-tabs', () => ({ WorkPhaseTabs: () => <div>work-phase-tabs</div> }))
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
  TableView: forwardRef<{ refresh: () => void }>(function TableViewStub(_props, ref) {
    useImperativeHandle(ref, () => ({ refresh: vi.fn() }))
    return <div />
  }),
}))

/** The page titles itself from the menu query (spec 0439): it needs a client, nothing is fetched. */
function renderPage(page: ReactNode) {
  return render(
    <QueryClientProvider client={new QueryClient()}>
      <MemoryRouter>{page}</MemoryRouter>
    </QueryClientProvider>,
  )
}

const newButton = () => screen.queryByRole('link', { name: i18n.t('workOrders.form.newStandalone') })

beforeAll(async () => {
  await i18n.changeLanguage('en')
})

beforeEach(() => {
  granted.clear()
})

describe('"New project work order" (spec 0431)', () => {
  it('links to the create page for who may create project work orders', () => {
    granted.add('project-work-orders.create')
    renderPage(<ProjectWorkOrdersTable />)

    expect(newButton()).toHaveAttribute('href', '/project-work-orders/new')
    expect(screen.getByText('work-phase-tabs')).toBeInTheDocument()
  })

  it('is hidden without project-work-orders.create, even with work-orders.create', () => {
    granted.add('work-orders.create')
    renderPage(<ProjectWorkOrdersTable />)

    expect(newButton()).not.toBeInTheDocument()
  })

  it('never appears on "Commesse"', () => {
    granted.add('work-orders.create')
    granted.add('project-work-orders.create')
    renderPage(<WorkOrdersTable />)

    expect(newButton()).not.toBeInTheDocument()
    expect(screen.getByText('work-phase-tabs')).toBeInTheDocument()
  })
})
