import { beforeAll, beforeEach, describe, expect, it, vi } from 'vitest'
import { fireEvent, render, screen } from '@testing-library/react'
import { QueryClient, QueryClientProvider } from '@tanstack/react-query'
import i18n from '@/i18n'
import { TreeView } from '@/features/tree/tree-view'
import type { TreeData } from '@/features/tree/tree-api'
import type { TreeModule } from '@/features/tree/tree-config'
import { WORK_ORDER_TREE_MODULE } from '@/features/work-orders/work-order-tree-config'
import { QUOTE_TREE_MODULE } from '@/features/quotes/quote-tree-config'

const getMock = vi.fn()

vi.mock('@/api/client', () => ({
  apiClient: { get: (...args: unknown[]) => getMock(...args) },
}))

const openViewMock = vi.fn()

vi.mock('@/features/modules/use-module-opener', () => ({
  useModuleOpener: () => ({ openView: openViewMock, sheet: null }),
}))

vi.mock('@/features/appearance/ui-scale-context', () => ({ useUiScale: () => ({ factor: 1 }) }))

// REQUIREMENT CHANGED (spec 0447, D-5): shared contract, hidden amounts are null values (no `amounts_visible`).
function tree(amountsVisible: boolean): TreeData {
  const amount = (cents: number) => (amountsVisible ? cents : null)
  const totals = {
    count: 3,
    clients: 2,
    values: { revenue_cents: amount(300000), mol_cents: amount(150000), collected_cents: amount(30000) },
  }
  return {
    levels: ['work_phase', 'registry'],
    generated_at: '2026-12-01T10:00:00+01:00',
    total: totals,
    nodes: [
      { ...totals, path: ['work_phase:to_plan'], label: null },
      { ...totals, path: ['work_phase:to_plan', 'registry:none'], label: null },
    ],
  }
}

function renderTree(module: TreeModule = WORK_ORDER_TREE_MODULE) {
  const client = new QueryClient({ defaultOptions: { queries: { retry: false } } })
  return render(
    <QueryClientProvider client={client}>
      <TreeView module={module} parentCategoryId={7} />
    </QueryClientProvider>,
  )
}

beforeAll(async () => {
  await i18n.changeLanguage('en')
})

beforeEach(() => {
  getMock.mockReset()
  window.localStorage.clear()
})

describe('TreeView, Commesse (spec 0445)', () => {
  it('asks the default levels with the page parent category and shows the nodes with the total', async () => {
    getMock.mockResolvedValue({ data: { success: true, message: 'OK', data: tree(true) } })

    renderTree()

    expect(await screen.findByText('Total')).toBeInTheDocument()
    expect(getMock).toHaveBeenCalledWith('/work-orders/tree', {
      params: { levels: ['business_function', 'supervisor', 'registry'], parent_category: 7 },
    })
    expect(screen.getByText('To plan')).toBeInTheDocument()
    expect(screen.getByRole('columnheader', { name: 'Revenue' })).toBeInTheDocument()
    expect(screen.getByRole('columnheader', { name: 'Margin %' })).toBeInTheDocument()
  })

  it('leaves the amount columns out when the server hides the amounts (AC-011)', async () => {
    getMock.mockResolvedValue({ data: { success: true, message: 'OK', data: tree(false) } })

    renderTree()

    expect(await screen.findByText('Total')).toBeInTheDocument()
    expect(screen.getByRole('columnheader', { name: 'Work orders' })).toBeInTheDocument()
    expect(screen.queryByRole('columnheader', { name: 'Revenue' })).not.toBeInTheDocument()
    expect(screen.queryByRole('columnheader', { name: 'Collected' })).not.toBeInTheDocument()
  })
})

describe('TreeView reset', () => {
  it('brings the levels and the search back to the defaults', async () => {
    window.localStorage.clear()
    getMock.mockResolvedValue({ data: { success: true, message: 'OK', data: tree(true) } })
    renderTree()
    expect(await screen.findByText('Total')).toBeInTheDocument()

    fireEvent.click(screen.getByRole('button', { name: /Business function › Supervisor$/ }))
    fireEvent.change(screen.getByRole('searchbox', { name: 'Search nodes' }), { target: { value: 'acme' } })
    expect(getMock).toHaveBeenLastCalledWith('/work-orders/tree', {
      params: { levels: ['business_function', 'supervisor'], parent_category: 7 },
    })

    fireEvent.click(screen.getByRole('button', { name: 'Reset' }))

    expect(screen.getByRole('searchbox', { name: 'Search nodes' })).toHaveValue('')
    expect(getMock).toHaveBeenLastCalledWith('/work-orders/tree', {
      params: { levels: ['business_function', 'supervisor', 'registry'], parent_category: 7 },
    })
  })
})

describe('TreeView node popup (spec 0445 D-15)', () => {
  it('lists the commesse of the node and opens one in the modal', async () => {
    window.localStorage.clear()
    openViewMock.mockReset()
    getMock.mockImplementation((url: string) =>
      Promise.resolve({
        data: {
          success: true,
          message: 'OK',
          data:
            url === '/work-orders/tree'
              ? tree(true)
              : {
                  records: [
                    { id: 41, code: 'COM-0041', title: 'Corso GOL', client: 'Acme', work_phase: 'to_plan', workflow_status: 'Aperta', revenue_cents: 100000, mol_cents: 50000, collected_cents: 0 },
                  ],
                },
        },
      }),
    )
    renderTree()
    expect(await screen.findByText('Total')).toBeInTheDocument()

    fireEvent.click(screen.getByRole('button', { name: 'Work orders of the node: To plan' }))

    expect(await screen.findByRole('dialog', { name: 'Work orders · To plan' })).toBeInTheDocument()
    expect(getMock).toHaveBeenLastCalledWith('/work-orders/tree/records', { params: { path: ['work_phase:to_plan'], parent_category: 7 } })
    expect(await screen.findByText('Corso GOL')).toBeInTheDocument()

    fireEvent.click(screen.getByRole('button', { name: 'Open the work order: COM-0041' }))

    expect(openViewMock).toHaveBeenCalledWith({ id: 41, actions: [] })
  })
})

describe('TreeView, Offerte (spec 0447)', () => {
  it('asks the quotes tree and leaves cost and margin out when the server hides them', async () => {
    window.localStorage.clear()
    const totals = { count: 2, clients: 2, values: { revenue_cents: 100000, cost_cents: null, margin_cents: null, accepted: 1 } }
    getMock.mockResolvedValue({
      data: {
        success: true,
        message: 'OK',
        data: { levels: ['status'], generated_at: '2026-12-02T10:00:00+01:00', total: totals, nodes: [{ ...totals, path: ['status:3'], label: 'Aperto' }] },
      },
    })

    renderTree(QUOTE_TREE_MODULE)

    expect(await screen.findByText('Aperto')).toBeInTheDocument()
    expect(getMock).toHaveBeenCalledWith('/quotes/tree', {
      params: { levels: ['business_function', 'status', 'registry'], parent_category: 7 },
    })
    expect(screen.getByRole('columnheader', { name: 'Revenue' })).toBeInTheDocument()
    expect(screen.getByRole('columnheader', { name: '% accepted' })).toBeInTheDocument()
    expect(screen.queryByRole('columnheader', { name: 'Costs' })).not.toBeInTheDocument()
    expect(screen.queryByRole('columnheader', { name: 'Margin %' })).not.toBeInTheDocument()
  })
})
