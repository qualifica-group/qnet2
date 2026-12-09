import { beforeAll, beforeEach, describe, expect, it, vi } from 'vitest'
import { forwardRef, useImperativeHandle, type ReactNode } from 'react'
import { fireEvent, render, screen, waitFor } from '@testing-library/react'
import { MemoryRouter } from 'react-router-dom'
import { QueryClient, QueryClientProvider } from '@tanstack/react-query'
import i18n from '@/i18n'
import { ConfirmDialogProvider } from '@/components/confirm-dialog'
import { RequestManagementTable } from '@/features/request-management/request-management-table'
import type { RowActionHandler } from '@/features/table/row-actions'
import type { TableActionDefinition, TableRow } from '@/features/table/types'
import type { BulkAction, TableSelection } from '@/features/table/use-bulk-actions-slot'
import type { OpenMode } from '@/features/modules/types'
import type { RequestWorkPanelWithPermissions } from '@/features/request-management/types'

/**
 * Spec 0049 AC-060: the `request-management` adapter mounts `<TableView>`,
 * wires the "Lavora" (`view`) row action through `useModuleOpener`
 * (resolved open-mode: modal Sheet vs `/request-management/:id` page), and
 * exposes no create/edit affordance — the record IS the Opportunity (D-9),
 * that CRUD lives on `opportunities.*`. The `delete` row action and the two
 * bulk flows (delete + operator assignment) were added by the user directive
 * 2026-07-23 and are asserted here too. The generic `<TableView>` (AG Grid +
 * SSRM) is stubbed with buttons that fire `onAction` for a fixed row,
 * mirroring the other Sheet-based adapters' suites (e.g. `LeadsTable`). The
 * adapter's other row action (`documents`) has its own suite,
 * `request-management-table-documents.test.tsx`.
 */

const canMock = vi.fn<(permission: string) => boolean>()
vi.mock('@/features/auth/use-abilities', () => ({
  useAbilities: () => ({
    can: (permission: string) => canMock(permission),
    hasRole: () => false,
    roles: [],
    isLoading: false,
  }),
}))

let requestManagementOpenMode: OpenMode = 'page'
vi.mock('@/features/modules/use-module-open-mode', () => ({
  useModuleOpenMode: () => requestManagementOpenMode,
}))

const navigateMock = vi.fn()
vi.mock('react-router-dom', async () => {
  const actual = await vi.importActual<typeof import('react-router-dom')>('react-router-dom')
  return { ...actual, useNavigate: () => navigateMock }
})

vi.mock('@/components/page-header', () => ({
  PageHeader: ({ actions }: { actions?: ReactNode }) => <div>{actions}</div>,
}))

const ROW: TableRow = { id: 7, actions: ['view'], name: 'Enterprise deal' }

function action(key: string): TableActionDefinition {
  return { key, label: `actions.${key}`, icon: 'eye', type: 'link', confirm: false }
}

let capturedOnAction: RowActionHandler | null = null
let capturedBulkActions: ((selection: TableSelection) => BulkAction[]) | null = null

let capturedScope: { productCategoryId?: number } | undefined

vi.mock('@/features/table/table-view', () => ({
  TableView: forwardRef<
    { refresh: () => void; clearSelection: () => void },
    {
      domain: string
      scope?: { productCategoryId?: number }
      onAction: RowActionHandler
      getBulkActions?: (selection: TableSelection) => BulkAction[]
    }
  >(function TableViewStub({ domain, scope, onAction, getBulkActions }, ref) {
      useImperativeHandle(ref, () => ({ refresh: () => {}, clearSelection: () => {} }))
      capturedOnAction = onAction
      capturedBulkActions = getBulkActions ?? null
      capturedScope = scope
      return (
        <div role="region" aria-label={`table-${domain}`}>
          <button type="button" onClick={() => onAction(action('view'), ROW)}>
            trigger-view
          </button>
          <button type="button" onClick={() => onAction(action('edit'), ROW)}>
            trigger-edit
          </button>
          <button type="button" onClick={() => onAction(action('delete'), ROW)}>
            trigger-delete
          </button>
          <button
            type="button"
            onClick={() => getBulkActions?.({ ids: [ROW.id], rows: [ROW] })[0]?.onSelect()}
          >
            trigger-bulk-assign
          </button>
        </div>
      )
  }),
}))

function panel(): RequestWorkPanelWithPermissions {
  return {
    // Deliberately different from `opportunity_id` (spec 0086 D-9/D-10): not
    // this suite's own concern (it only checks the fetch/navigate CALL
    // argument, which is the route id, i.e. `ROW.id`), but kept apart
    // everywhere so a coincidental pass never hides an inverted wiring
    // elsewhere.
    id: 4001,
    opportunity_id: 8001,
    name: 'Enterprise deal',
    registry: { id: 10, name: 'Acme S.p.A.' },
    registry_lock_reason: null,
    referent: null,
    commercial_id: null,
    commercial: null,
    commercial_partner_id: null,
    commercial_partner: null,
    source_id: null,
    source: null,
    reporter_id: null,
    reporter: null,
    supervisor_id: null,
    supervisor: null,
    operator_id: null,
    operator: null,
    operational_site_id: null,
    operational_site: null,
    is_transferred: false,
    transferred_from: null,
    status: { source: 'default', distinct_count: 0, entries: [] },
    product_lines: [],
    offer_lines: [],
    client_identity: null,
    client_contacts: { owner: null, items: [] },
    client_address: null,
    client_referents: [],
    referent_contacts: { owner: null, items: [] },
    next_callback_at: null,
    attribute_values: {},
    applicable_attributes: [],
    attribute_layout: null,
    quote_workflow_status_id: null,
    quote_workflow_status: null,
    quote_workflow_statuses: [],
    estimated_value: null,
    expected_close_date: null,
    success_probability: null,
    permissions: {
      resource: { view: true, create: false, update: true, delete: false, export: false, import: false },
      fields: {},
      actions: {},
    },
  }
}

const fetchRequestWorkPanelMock = vi.fn()
const deleteRequestMock = vi.fn()
const assignRequestOperatorsMock = vi.fn()
const fetchRequestManagementCategoriesMock = vi.fn()
const transferRequestsMock = vi.fn()
vi.mock('@/features/request-management/api', () => ({
  fetchRequestWorkPanel: (...args: unknown[]) => fetchRequestWorkPanelMock(...args),
  updateRequestWork: vi.fn(),
  deleteRequest: (...args: unknown[]) => deleteRequestMock(...args),
  assignRequestOperators: (...args: unknown[]) => assignRequestOperatorsMock(...args),
  // Spec 0104: pulled in by the table's bulk GA1 flow; this suite
  // exercises neither, it only has to satisfy the module surface.
  assignRequestManagerGa1: vi.fn(),
  fetchCategoryManagerLabels: vi.fn(),
  transferRequests: (...args: unknown[]) => transferRequestsMock(...args),
  fetchRequestManagementCategories: (...args: unknown[]) => fetchRequestManagementCategoriesMock(...args),
}))

// Opening the shared popup resolves the selection's competence requirement
// (spec 0110 AC-041); this suite is not about that filter — it only has to
// keep the lookup off the network. Covered by
// `request-management-table-assign-competence.test.tsx`.
vi.mock('@/features/assignment/api', () => ({
  fetchAssignmentScope: vi
    .fn()
    .mockResolvedValue({ product_category_ids: [], operational_site_id: null, campaign_ids: [] }),
}))

function renderTable(client = new QueryClient({ defaultOptions: { queries: { retry: false } } })) {
  return render(
    <QueryClientProvider client={client}>
      {/* The work panel's anagraphic section mounts `ContactsManager`, whose
          delete flow needs the app-level confirm dialog. */}
      <ConfirmDialogProvider>
        <MemoryRouter>
          <RequestManagementTable />
        </MemoryRouter>
      </ConfirmDialogProvider>
    </QueryClientProvider>,
  )
}

beforeAll(async () => {
  await i18n.changeLanguage('en')
})

beforeEach(() => {
  window.localStorage.clear()
  // These cases drive the single-category strip; the root level is the default since 2026-11-05.
  window.localStorage.setItem('request-management.category-tab-level', 'all')
  requestManagementOpenMode = 'page'
  navigateMock.mockReset()
  capturedOnAction = null
  capturedBulkActions = null
  canMock.mockReset()
  canMock.mockReturnValue(true)
  capturedScope = undefined
  deleteRequestMock.mockReset()
  deleteRequestMock.mockResolvedValue(undefined)
  assignRequestOperatorsMock.mockReset()
  assignRequestOperatorsMock.mockResolvedValue({ assigned: 1 })
  transferRequestsMock.mockReset()
  transferRequestsMock.mockResolvedValue({ transferred: 1 })
  fetchRequestWorkPanelMock.mockReset()
  fetchRequestWorkPanelMock.mockResolvedValue(panel())
  fetchRequestManagementCategoriesMock.mockReset()
  fetchRequestManagementCategoriesMock.mockResolvedValue([])
})

describe('RequestManagementTable (spec 0049 AC-060)', () => {
  it('mounts <TableView domain="request-management">', () => {
    renderTable()

    expect(screen.getByRole('region', { name: 'table-request-management' })).toBeInTheDocument()
    expect(capturedOnAction).not.toBeNull()
  })

  it('no longer renders the statistics toggle or panel, even with the statistics permission (spec 0185)', () => {
    canMock.mockReturnValue(true)
    renderTable()

    expect(screen.queryByRole('button', { name: 'Show statistics' })).not.toBeInTheDocument()
    expect(screen.queryByRole('region', { name: 'Request Management dashboard' })).not.toBeInTheDocument()
  })

  it('navigates to the deep-link page on the view action in page mode', async () => {
    requestManagementOpenMode = 'page'
    renderTable()

    fireEvent.click(screen.getByText('trigger-view'))

    await waitFor(() => expect(navigateMock).toHaveBeenCalledWith('/request-management/7'))
    expect(fetchRequestWorkPanelMock).not.toHaveBeenCalled()
  })

  it('opens the modal Sheet with the work panel on the view action in modal mode, without navigating', async () => {
    requestManagementOpenMode = 'modal'
    renderTable()

    fireEvent.click(screen.getByText('trigger-view'))

    await waitFor(() => expect(fetchRequestWorkPanelMock).toHaveBeenCalledWith('/request-management', 7))
    expect(await screen.findAllByRole('heading', { name: 'Preliminary information' })).not.toHaveLength(0)
    expect(navigateMock).not.toHaveBeenCalled()
  })

  it('ignores the edit action key: still no create/edit affordance', () => {
    renderTable()

    fireEvent.click(screen.getByText('trigger-edit'))

    expect(navigateMock).not.toHaveBeenCalled()
    expect(fetchRequestWorkPanelMock).not.toHaveBeenCalled()
    expect(screen.queryByRole('button', { name: /^edit$/i })).not.toBeInTheDocument()
  })

  // Requirement changed (user directive 2026-07-23): `delete` used to be an
  // ignored key, it now runs the delete flow against its own endpoint.
  it('deletes the row through the request-management endpoint on the delete action', async () => {
    renderTable()

    fireEvent.click(screen.getByText('trigger-delete'))

    await waitFor(() => expect(deleteRequestMock).toHaveBeenCalledWith('/request-management', 7))
    expect(navigateMock).not.toHaveBeenCalled()
  })

  it('offers the bulk "assign operators" action, which opens the shared popup', async () => {
    renderTable()

    expect(capturedBulkActions).not.toBeNull()
    fireEvent.click(screen.getByText('trigger-bulk-assign'))

    expect(await screen.findByRole('dialog')).toHaveTextContent('Assign operators')
  })

  // User directive 2026-08-03: the popup writes the Sede AND the Operatore, so
  // it takes `assignOperator` on top of `update` — the same pair the endpoint
  // now gates on, for a role restricted on those two fields. Requirement
  // changed by spec 0079: the slot now carries a SECOND, independently gated
  // bulk action ("transfer-contact"), so losing `assignOperator` alone only
  // drops the "assign operators" entry, not the whole slot (mirrors
  // `LeadsTable`'s own two-bulk-action gating, `leads-table-assign.test.tsx`).
  it('drops only the "assign operators" entry for an actor without request-management.assignOperator', () => {
    canMock.mockImplementation((permission) => permission !== 'request-management.assignOperator')
    renderTable()

    // The GA1 entry (spec 0104) hangs off its OWN ability, so it survives.
    expect(capturedBulkActions?.({ ids: [ROW.id], rows: [ROW] }).map((entry) => entry.key)).toEqual([
      'assign-manager-ga1',
      'transfer-contact',
    ])
  })

  it('leaves the bulk slot unwired when the actor has no assign, GA1 or transfer ability', () => {
    canMock.mockImplementation(
      (permission) =>
        permission !== 'request-management.assignOperator' &&
        permission !== 'request-management.assignManagerGa1' &&
        permission !== 'request-management.transferContact',
    )
    renderTable()

    expect(capturedBulkActions).toBeNull()
  })
})

/**
 * Spec 0064: the category tab strip above the table, and its wiring into
 * `<TableView scope>`. `<TableView>` stays stubbed (framework piece outside
 * this microtask's ownership boundary here); the strip itself, and the scope
 * it produces, are the real production components.
 */
describe('RequestManagementTable category tabs (spec 0064)', () => {
  it('mounts "Tutte" selected by default, plus one tab per returned category, with no scope on the table (AC-019)', async () => {
    fetchRequestManagementCategoriesMock.mockResolvedValue([
      { id: 12, name: 'GOL - Lombardia', requests_count: 128 },
    ])
    renderTable()

    expect(await screen.findByRole('tab', { name: /GOL - Lombardia/ })).toBeInTheDocument()
    expect(screen.getByRole('tab', { name: 'All' })).toHaveAttribute('aria-selected', 'true')
    expect(capturedScope).toBeUndefined()
  })

  it('scopes the table to the selected category, and clears the scope back on "Tutte" (AC-020)', async () => {
    fetchRequestManagementCategoriesMock.mockResolvedValue([
      { id: 12, name: 'GOL - Lombardia', requests_count: 128 },
    ])
    renderTable()
    const categoryTab = await screen.findByRole('tab', { name: /GOL - Lombardia/ })

    fireEvent.mouseDown(categoryTab)

    await waitFor(() => expect(capturedScope).toEqual({ productCategoryId: 12 }))

    fireEvent.mouseDown(screen.getByRole('tab', { name: 'All' }))

    await waitFor(() => expect(capturedScope).toBeUndefined())
  })

  it('survives a remount of the page (localStorage persistence, AC-021)', async () => {
    fetchRequestManagementCategoriesMock.mockResolvedValue([
      { id: 12, name: 'GOL - Lombardia', requests_count: 128 },
    ])
    const first = renderTable()
    fireEvent.mouseDown(await screen.findByRole('tab', { name: /GOL - Lombardia/ }))
    await waitFor(() => expect(capturedScope).toEqual({ productCategoryId: 12 }))
    first.unmount()

    renderTable()

    await waitFor(() =>
      expect(screen.getByRole('tab', { name: /GOL - Lombardia/ })).toHaveAttribute('aria-selected', 'true'),
    )
    expect(capturedScope).toEqual({ productCategoryId: 12 })
  })

  // Bug fix 2026-09-29: moving a request to another category from the work
  // page left the strip and its counts stale on the way back (5-minute cache).
  it('re-reads the categories when the table mounts again on the same cache (back from the work page)', async () => {
    fetchRequestManagementCategoriesMock.mockResolvedValue([
      { id: 12, name: 'GOL - Lombardia', requests_count: 128 },
    ])
    const client = new QueryClient({ defaultOptions: { queries: { retry: false } } })
    const first = renderTable(client)
    await screen.findByRole('tab', { name: /GOL - Lombardia/ })
    first.unmount()
    fetchRequestManagementCategoriesMock.mockResolvedValue([
      { id: 12, name: 'GOL - Lombardia', requests_count: 127 },
      { id: 14, name: 'GOL - Molise', requests_count: 1 },
    ])

    renderTable(client)

    expect(await screen.findByRole('tab', { name: /GOL - Molise/ })).toBeInTheDocument()
    expect(fetchRequestManagementCategoriesMock).toHaveBeenCalledTimes(2)
  })

  it('re-reads the categories after a write made with the table still mounted', async () => {
    renderTable()
    await waitFor(() => expect(fetchRequestManagementCategoriesMock).toHaveBeenCalledTimes(1))

    fireEvent.click(screen.getByText('trigger-delete'))

    await waitFor(() => expect(fetchRequestManagementCategoriesMock).toHaveBeenCalledTimes(2))
  })

  it('falls back to "Tutte" without error when the persisted category is gone from the live list', async () => {
    window.localStorage.setItem('request-management.category-tab', '999')
    fetchRequestManagementCategoriesMock.mockResolvedValue([
      { id: 12, name: 'GOL - Lombardia', requests_count: 128 },
    ])

    renderTable()

    await screen.findByRole('tab', { name: /GOL - Lombardia/ })
    expect(screen.getByRole('tab', { name: 'All' })).toHaveAttribute('aria-selected', 'true')
    expect(capturedScope).toBeUndefined()
  })
})
