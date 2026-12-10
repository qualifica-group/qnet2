import { beforeEach, describe, expect, it, vi } from 'vitest'
import { fireEvent, render, screen, waitFor, within } from '@testing-library/react'
import { RouterProvider, createMemoryRouter } from 'react-router-dom'
import { QueryClient, QueryClientProvider } from '@tanstack/react-query'
import i18n from '@/i18n'
import { ConfirmContext, type ConfirmFn } from '@/components/confirm-dialog-context'
import AiAssistantRestrictionsPage from '@/features/ai-assistant-restrictions/ai-assistant-restrictions-page'
import type { RoleRestrictions } from '@/features/ai-assistant-restrictions/types'

/** Spec 0457, AC-007: the "Groups" tab. The API module is mocked; the API contract is the frozen one of the spec. */

const fetchRolesMock = vi.fn()
const saveRolesMock = vi.fn()
const fetchUsersMock = vi.fn()

vi.mock('@/features/ai-assistant-restrictions/api', () => ({
  fetchRoleRestrictions: () => fetchRolesMock(),
  saveRoleRestrictions: (payload: unknown) => saveRolesMock(payload),
  fetchUserRestrictions: () => fetchUsersMock(),
  saveUserRestrictions: vi.fn(),
}))
vi.mock('@/routes/breadcrumbs', () => ({ AppBreadcrumbs: () => null }))
vi.mock('@/features/appearance/ui-scale-context', () => ({ useUiScale: () => ({ factor: 1 }) }))
vi.mock('ag-grid-react', async () => ({ AgGridReact: (await import('@/features/ai-assistant-restrictions/ai-restriction-test-stubs')).GridStub }))

const author = { id: 1, name: 'Ada Admin' }
const sales: RoleRestrictions = { id: 3, name: 'Sales', forbidden: ['delete'], updated_at: '2026-12-01T10:00:00Z', updated_by: author }
const support: RoleRestrictions = { id: 4, name: 'Support', forbidden: [], updated_at: null, updated_by: null }

function renderPage(confirm: ConfirmFn = vi.fn<ConfirmFn>().mockResolvedValue(false)) {
  const router = createMemoryRouter(
    [
      { path: '/dev/ai-assistant-restrictions', element: <AiAssistantRestrictionsPage /> },
      { path: '/elsewhere', element: <p>elsewhere</p> },
    ],
    { initialEntries: ['/dev/ai-assistant-restrictions'] },
  )
  const client = new QueryClient({ defaultOptions: { queries: { retry: false } } })
  render(
    <QueryClientProvider client={client}>
      <ConfirmContext.Provider value={confirm}>
        <RouterProvider router={router} />
      </ConfirmContext.Provider>
    </QueryClientProvider>,
  )
  return { router, confirm }
}

const box = (role: string, action: string) => screen.getByRole('checkbox', { name: `${role} — ${action}` })

beforeEach(async () => {
  await i18n.changeLanguage('en')
  fetchRolesMock.mockReset().mockResolvedValue({ items: [sales, support] })
  saveRolesMock.mockReset()
  fetchUsersMock.mockReset().mockResolvedValue({ items: [] })
})

describe('Groups tab', () => {
  it('lists the roles with the author and date of the last change, and searches by name', async () => {
    renderPage()

    expect(await screen.findByText('Sales')).toBeInTheDocument()
    expect(screen.getByText(/Ada Admin, /)).toBeInTheDocument()
    expect(screen.getByText('Never changed')).toBeInTheDocument()
    expect(box('Sales', 'Forbid deleting')).toBeChecked()
    expect(box('Support', 'Forbid deleting')).not.toBeChecked()

    fireEvent.change(screen.getByRole('searchbox', { name: 'Search by name' }), { target: { value: 'supp' } })

    expect(screen.queryByText('Sales')).not.toBeInTheDocument()
    expect(screen.getByText('Support')).toBeInTheDocument()
  })

  it('checks and locks the other three when reading is forbidden, and gives them back as they were when it is cleared', async () => {
    renderPage()
    await screen.findByText('Sales')

    fireEvent.click(box('Sales', 'Forbid reading'))

    for (const action of ['Forbid creating', 'Forbid editing', 'Forbid deleting']) {
      expect(box('Sales', action)).toBeChecked()
      expect(box('Sales', action)).toBeDisabled()
    }

    fireEvent.click(box('Sales', 'Forbid reading'))

    expect(box('Sales', 'Forbid creating')).not.toBeChecked()
    expect(box('Sales', 'Forbid creating')).toBeEnabled()
    expect(box('Sales', 'Forbid deleting')).toBeChecked()
  })

  it('reads the people again after a save, because they inherit from the roles', async () => {
    saveRolesMock.mockResolvedValue({ items: [sales, support] })
    renderPage()
    await screen.findByText('Sales')
    expect(fetchUsersMock).toHaveBeenCalledTimes(1)

    fireEvent.click(box('Support', 'Forbid creating'))
    fireEvent.click(screen.getByRole('button', { name: 'Save' }))

    await waitFor(() => expect(fetchUsersMock).toHaveBeenCalledTimes(2))
  })

  it('saves only the rows that changed, and shows what the server answers', async () => {
    const saved = { ...support, forbidden: ['create'], updated_at: '2026-12-10T09:00:00Z', updated_by: author }
    saveRolesMock.mockResolvedValue({ items: [sales, saved] })
    renderPage()
    await screen.findByText('Sales')
    expect(screen.getByRole('button', { name: 'Save' })).toBeDisabled()

    fireEvent.click(box('Support', 'Forbid creating'))
    fireEvent.click(screen.getByRole('button', { name: 'Save' }))

    await waitFor(() => expect(saveRolesMock).toHaveBeenCalledWith({ items: [{ id: 4, forbidden: ['create'] }] }))
    await waitFor(() => expect(screen.queryByText('Never changed')).not.toBeInTheDocument())
    expect(screen.getByRole('button', { name: 'Save' })).toBeDisabled()
  })

  it('keeps an edit made while the save is under way', async () => {
    let answer: (list: { items: RoleRestrictions[] }) => void = () => {}
    saveRolesMock.mockReturnValue(new Promise((resolve) => { answer = resolve }))
    renderPage()
    await screen.findByText('Sales')
    fireEvent.click(box('Support', 'Forbid creating'))
    fireEvent.click(screen.getByRole('button', { name: 'Save' }))
    await waitFor(() => expect(saveRolesMock).toHaveBeenCalledTimes(1))

    fireEvent.click(box('Sales', 'Forbid editing'))
    answer({ items: [sales, { ...support, forbidden: ['create'] }] })

    await waitFor(() => expect(screen.getByRole('button', { name: 'Save' })).toBeEnabled())
    expect(box('Sales', 'Forbid editing')).toBeChecked()
    expect(box('Support', 'Forbid creating')).toBeChecked()
  })

  it('keeps an edit undone while its save is under way: the box stays free and can be saved', async () => {
    let answer: (list: { items: RoleRestrictions[] }) => void = () => {}
    saveRolesMock.mockReturnValue(new Promise((resolve) => { answer = resolve }))
    renderPage()
    await screen.findByText('Sales')
    fireEvent.click(box('Support', 'Forbid creating'))
    fireEvent.click(screen.getByRole('button', { name: 'Save' }))
    await waitFor(() => expect(saveRolesMock).toHaveBeenCalledTimes(1))

    fireEvent.click(box('Support', 'Forbid creating'))
    answer({ items: [sales, { ...support, forbidden: ['create'] }] })

    await waitFor(() => expect(screen.getByRole('button', { name: 'Save' })).toBeEnabled())
    expect(box('Support', 'Forbid creating')).not.toBeChecked()
  })

  it('drops a row from the save when its edit is undone', async () => {
    renderPage()
    await screen.findByText('Sales')

    fireEvent.click(box('Support', 'Forbid creating'))
    fireEvent.click(box('Support', 'Forbid creating'))

    expect(screen.getByRole('button', { name: 'Save' })).toBeDisabled()
  })

  it('asks before leaving with unsaved edits, and not without them', async () => {
    const { router, confirm } = renderPage()
    await screen.findByText('Sales')

    await router.navigate('/elsewhere')
    await waitFor(() => expect(router.state.location.pathname).toBe('/elsewhere'))
    expect(confirm).not.toHaveBeenCalled()

    await router.navigate('/dev/ai-assistant-restrictions')
    await screen.findByText('Sales')
    fireEvent.click(box('Support', 'Forbid creating'))
    await router.navigate('/elsewhere')

    await waitFor(() => expect(confirm).toHaveBeenCalledWith(expect.objectContaining({ title: 'Unsaved changes' })))
    expect(router.state.location.pathname).toBe('/dev/ai-assistant-restrictions')
  })

  it('shows the loading error with an alert', async () => {
    fetchRolesMock.mockRejectedValue(new Error('boom'))
    renderPage()

    expect(await screen.findByRole('alert')).toHaveTextContent('could not be loaded')
    expect(within(screen.getByRole('tablist')).getByRole('tab', { name: 'Groups' })).toBeInTheDocument()
  })
})
