import { beforeAll, beforeEach, describe, expect, it, vi } from 'vitest'
import { forwardRef, useImperativeHandle, type ReactNode } from 'react'
import { act, fireEvent, render, screen, waitFor, within } from '@testing-library/react'
import { MemoryRouter } from 'react-router-dom'
import { QueryClient, QueryClientProvider } from '@tanstack/react-query'
import i18n from '@/i18n'
import { RequestManagementTable } from '@/features/request-management/request-management-table'
import type { RowActionHandler } from '@/features/table/row-actions'
import type { TableActionDefinition, TableRow } from '@/features/table/types'
import { FULL_PERMISSIONS, workPanel } from '@/features/request-management/request-work-panel-fixtures'

/**
 * The `notes` row action of the request-management adapter (direttiva utente
 * 2026-08-07): same wiring the Offerte grid uses (`quotes-table-notes.test.tsx`)
 * — `entityId` is the PARENT Opportunity, where the thread lives (passing the
 * Offerta id would 422 the note endpoints), and `lockedQuoteId` is the row's
 * OWN Offerta, which filters the list and pins the composer to it.
 *
 * `<TableView>` and `NotesSection` are stubbed: their own behavior is covered
 * by their suites, this one is about what the adapter passes to the dialog.
 */

vi.mock('@/features/modules/use-module-open-mode', () => ({
  useModuleOpenMode: () => 'page',
}))

const canMock = vi.fn<(permission: string) => boolean>()
vi.mock('@/features/auth/use-abilities', () => ({
  useAbilities: () => ({
    can: (permission: string) => canMock(permission),
    hasRole: () => false,
    roles: [],
    isLoading: false,
  }),
}))

vi.mock('@/components/page-header', () => ({
  PageHeader: ({ actions }: { actions?: ReactNode }) => <div>{actions}</div>,
}))

// The callback date above the thread reads the work panel fresh on open and
// saves through the panel's own sparse PATCH (user directive 2026-11-28).
const fetchRequestWorkPanelMock = vi.fn()
const updateRequestWorkMock = vi.fn()
vi.mock('@/features/request-management/api', async (importOriginal) => ({
  ...(await importOriginal<typeof import('@/features/request-management/api')>()),
  fetchRequestWorkPanel: (...args: unknown[]) => fetchRequestWorkPanelMock(...args),
  updateRequestWork: (...args: unknown[]) => updateRequestWorkMock(...args),
}))

const CALLBACK_PERMISSION = { visible: true, hidden: false, required: false, disabled: false }

function callbackPanel(nextCallbackAt: string | null, editable: boolean) {
  return workPanel({
    id: 7,
    next_callback_at: nextCallbackAt,
    permissions: {
      ...FULL_PERMISSIONS,
      fields: { next_callback_at: { ...CALLBACK_PERMISSION, editable, readonly: !editable } },
    },
  })
}

const notesSectionMock = vi.fn()
vi.mock('@/features/notes/notes-section', () => ({
  NotesSection: (props: {
    entityType: string
    entityId: number
    lockedQuoteId?: number | null
    onThreadChanged?: () => void
  }) => {
    notesSectionMock(props)
    return <div>{`notes-section:${props.entityType}:${props.entityId}:${props.lockedQuoteId}`}</div>
  },
}))

// `opportunity_id` deliberately DIFFERENT from `id` (the row's Offerta id):
// an inverted wiring fails the assertions instead of passing by coincidence.
const ROW: TableRow = { id: 7, opportunity_id: 99, actions: ['view', 'notes'], notes_count: 2 }

const NOTES_ACTION: TableActionDefinition = {
  key: 'notes',
  label: 'actions.notes',
  icon: 'messages-square',
  type: 'action',
  confirm: false,
  count_field: 'notes_count',
}

const refreshMock = vi.fn()
// The row the stub's trigger hands to `onAction`; a test may swap it.
let triggerRow: TableRow = ROW

vi.mock('@/features/table/table-view', () => ({
  TableView: forwardRef<{ refresh: () => void }, { domain: string; onAction: RowActionHandler }>(
    function TableViewStub({ domain, onAction }, ref) {
      useImperativeHandle(ref, () => ({ refresh: refreshMock }))
      return (
        <div role="region" aria-label={`table-${domain}`}>
          <button type="button" onClick={() => onAction(NOTES_ACTION, triggerRow)}>
            trigger-notes
          </button>
        </div>
      )
    },
  ),
}))

function renderTable(client = new QueryClient({ defaultOptions: { queries: { retry: false } } })) {
  return render(
    <QueryClientProvider client={client}>
      <MemoryRouter>
        <RequestManagementTable />
      </MemoryRouter>
    </QueryClientProvider>,
  )
}

beforeAll(async () => {
  await i18n.changeLanguage('en')
})

beforeEach(() => {
  canMock.mockReset()
  canMock.mockReturnValue(true)
  refreshMock.mockReset()
  notesSectionMock.mockReset()
  triggerRow = ROW
  fetchRequestWorkPanelMock.mockReset()
  // Pending by default: what the dialog shows before the fresh panel lands.
  fetchRequestWorkPanelMock.mockReturnValue(new Promise(() => {}))
  updateRequestWorkMock.mockReset()
})

describe('RequestManagementTable — "notes" row action', () => {
  it('opens the thread of the parent Opportunity locked on the row\'s Offerta', () => {
    renderTable()

    fireEvent.click(screen.getByRole('button', { name: 'trigger-notes' }))

    expect(screen.getByRole('dialog')).toBeInTheDocument()
    expect(screen.getByText('notes-section:request-management:99:7')).toBeInTheDocument()
    expect(notesSectionMock).toHaveBeenCalledWith(
      expect.objectContaining({ entityType: 'request-management', entityId: 99, lockedQuoteId: 7 }),
    )
  })

  it('refreshes the grid when the dialog closes', () => {
    renderTable()

    fireEvent.click(screen.getByRole('button', { name: 'trigger-notes' }))
    fireEvent.keyDown(screen.getByRole('dialog'), { key: 'Escape' })

    expect(screen.queryByRole('dialog')).not.toBeInTheDocument()
    expect(refreshMock).toHaveBeenCalledTimes(1)
  })

  it('marks the dashboard stale on every write in the thread, so "N. Telefonate Effettuate" moves', () => {
    const client = new QueryClient({ defaultOptions: { queries: { retry: false } } })
    const dashboardKey = ['request-management', 'dashboard', { date_from: '2026-09-01' }]
    client.setQueryData(dashboardKey, { summary: [] })
    renderTable(client)

    fireEvent.click(screen.getByRole('button', { name: 'trigger-notes' }))
    const props = notesSectionMock.mock.calls.at(-1)?.[0] as { onThreadChanged?: () => void }
    expect(client.getQueryState(dashboardKey)?.isInvalidated).toBe(false)

    act(() => props.onThreadChanged?.())

    expect(client.getQueryState(dashboardKey)?.isInvalidated).toBe(true)
  })

  it('shows the row\'s callback date above the thread (ticket #427847)', () => {
    triggerRow = { ...ROW, next_callback_at: '2026-11-20T10:30:00' }
    renderTable()

    fireEvent.click(screen.getByRole('button', { name: 'trigger-notes' }))

    expect(within(screen.getByRole('dialog')).getByText('Callback date: 20/11/2026 10:30')).toBeInTheDocument()
  })

  it('says when the row has no callback date (ticket #427847)', () => {
    renderTable()

    fireEvent.click(screen.getByRole('button', { name: 'trigger-notes' }))

    expect(within(screen.getByRole('dialog')).getByText('No callback date set')).toBeInTheDocument()
  })
})

describe('RequestManagementTable — editable callback date above the notes (2026-11-28)', () => {
  it('stays read-only when the server does not let the actor edit it', async () => {
    fetchRequestWorkPanelMock.mockResolvedValue(callbackPanel('2026-11-21T09:00', false))
    renderTable()

    fireEvent.click(screen.getByRole('button', { name: 'trigger-notes' }))

    const dialog = screen.getByRole('dialog')
    expect(await within(dialog).findByText('Callback date: 21/11/2026 09:00')).toBeInTheDocument()
    expect(within(dialog).queryByRole('button', { name: 'Save' })).not.toBeInTheDocument()
  })

  it('edits the date in place and saves ONLY next_callback_at', async () => {
    fetchRequestWorkPanelMock.mockResolvedValue(callbackPanel('2026-11-21T09:00', true))
    updateRequestWorkMock.mockResolvedValue(callbackPanel('2026-12-02T09:00', true))
    renderTable()

    fireEvent.click(screen.getByRole('button', { name: 'trigger-notes' }))

    const dialog = screen.getByRole('dialog')
    const dateInput = await within(dialog).findByLabelText('Callback date')
    expect(dateInput).toHaveValue('2026-11-21')
    const save = within(dialog).getByRole('button', { name: 'Save' })
    expect(save).toBeDisabled()

    fireEvent.change(dateInput, { target: { value: '2026-12-02' } })
    fireEvent.click(save)

    await waitFor(() => expect(updateRequestWorkMock).toHaveBeenCalledTimes(1))
    expect(updateRequestWorkMock).toHaveBeenCalledWith('/request-management', 7, {
      next_callback_at: '2026-12-02T09:00',
    })
    await waitFor(() => expect(within(dialog).getByRole('button', { name: 'Save' })).toBeDisabled())
  })

  it('clears the date with null, never an empty string', async () => {
    fetchRequestWorkPanelMock.mockResolvedValue(callbackPanel('2026-11-21T09:00', true))
    updateRequestWorkMock.mockResolvedValue(callbackPanel(null, true))
    renderTable()

    fireEvent.click(screen.getByRole('button', { name: 'trigger-notes' }))

    const dialog = screen.getByRole('dialog')
    fireEvent.change(await within(dialog).findByLabelText('Callback date'), { target: { value: '' } })
    fireEvent.click(within(dialog).getByRole('button', { name: 'Save' }))

    await waitFor(() =>
      expect(updateRequestWorkMock).toHaveBeenCalledWith('/request-management', 7, { next_callback_at: null }),
    )
  })
})
