import { beforeEach, describe, expect, it, vi } from 'vitest'
import { fireEvent, render, screen, waitFor, within } from '@testing-library/react'
import { RouterProvider, createMemoryRouter } from 'react-router-dom'
import { QueryClient, QueryClientProvider } from '@tanstack/react-query'
import i18n from '@/i18n'
import { ConfirmContext, type ConfirmFn } from '@/components/confirm-dialog-context'
import AiAssistantRestrictionsPage from '@/features/ai-assistant-restrictions/ai-assistant-restrictions-page'
import type { ActionState, AiAction, UserRestrictions } from '@/features/ai-assistant-restrictions/types'

/** Spec 0457, AC-008: the "People" tab. The API module is mocked; the API contract is the frozen one of the spec. */

const fetchUsersMock = vi.fn()
const saveUsersMock = vi.fn()

vi.mock('@/features/ai-assistant-restrictions/api', () => ({
  fetchRoleRestrictions: () => Promise.resolve({ items: [] }),
  saveRoleRestrictions: vi.fn(),
  fetchUserRestrictions: () => fetchUsersMock(),
  saveUserRestrictions: (payload: unknown) => saveUsersMock(payload),
}))
vi.mock('@/routes/breadcrumbs', () => ({ AppBreadcrumbs: () => null }))
vi.mock('@/features/appearance/ui-scale-context', () => ({ useUiScale: () => ({ factor: 1 }) }))
vi.mock('ag-grid-react', async () => ({ AgGridReact: (await import('@/features/ai-assistant-restrictions/ai-restriction-test-stubs')).GridStub }))

const author = { id: 1, name: 'Ada Admin' }
const state = (forbidden: boolean, inherited: boolean, override: boolean | null): ActionState => ({ forbidden, inherited, override })
const free = state(false, false, null)

function person(id: number, name: string, actions: Record<AiAction, ActionState>, own = false): UserRestrictions {
  return {
    id,
    name,
    roles: ['Sales'],
    actions,
    updated_at: own ? '2026-12-02T08:00:00Z' : null,
    updated_by: own ? author : null,
  }
}

// Ann: the role forbids deleting. Bob: the role forbids reading, which drags the other three.
const ann = person(10, 'Ann', { read: free, create: free, update: free, delete: state(true, true, null) })
const bob = person(11, 'Bob', {
  read: state(true, true, null),
  create: state(true, false, null),
  update: state(true, false, null),
  delete: state(true, true, null),
})
const cara = person(12, 'Cara', { read: free, create: state(true, false, true), update: free, delete: free }, true)

const NONE = { read: null, create: null, update: null, delete: null }

function renderPeople(confirm: ConfirmFn = vi.fn<ConfirmFn>().mockResolvedValue(false)) {
  const router = createMemoryRouter(
    [
      { path: '/dev/ai-assistant-restrictions', element: <AiAssistantRestrictionsPage /> },
      { path: '/elsewhere', element: <p>elsewhere</p> },
    ],
    { initialEntries: ['/dev/ai-assistant-restrictions'] },
  )
  render(
    <QueryClientProvider client={new QueryClient({ defaultOptions: { queries: { retry: false } } })}>
      <ConfirmContext.Provider value={confirm}>
        <RouterProvider router={router} />
      </ConfirmContext.Provider>
    </QueryClientProvider>,
  )
  fireEvent.mouseDown(screen.getByRole('tab', { name: 'People' }))
  return { router, confirm }
}

const rowOf = (name: string) => screen.getAllByRole('row').find((row) => within(row).queryByText(name))!
const box = (name: string, action: string) => screen.getByRole('checkbox', { name: `${name} — ${action}` })
const MARK = 'Set for the person'

beforeEach(async () => {
  await i18n.changeLanguage('en')
  fetchUsersMock.mockReset().mockResolvedValue({ items: [ann, bob, cara] })
  saveUsersMock.mockReset()
})

describe('People tab', () => {
  it('shows the effective state of each box, the roles and who changed the row last', async () => {
    renderPeople()

    expect(await screen.findByText('Ann')).toBeInTheDocument()
    expect(box('Ann', 'Forbid deleting')).toBeChecked()
    expect(box('Ann', 'Forbid creating')).not.toBeChecked()
    expect(within(rowOf('Ann')).getByText('Sales')).toBeInTheDocument()
    expect(within(rowOf('Cara')).getByText(/Ada Admin, /)).toBeInTheDocument()
    expect(within(rowOf('Ann')).queryByText(MARK)).not.toBeInTheDocument()
  })

  it('creates the person\'s own setting opposite to what is seen, and marks it', async () => {
    renderPeople()
    await screen.findByText('Ann')

    fireEvent.click(box('Ann', 'Forbid creating'))
    fireEvent.click(box('Ann', 'Forbid deleting'))

    expect(box('Ann', 'Forbid creating')).toBeChecked()
    expect(box('Ann', 'Forbid deleting')).not.toBeChecked()
    expect(within(rowOf('Ann')).getAllByText(MARK)).toHaveLength(2)
  })

  it('keeps an edit made while the save is under way, and forgets the edits of a person no longer listed', async () => {
    let answer: (list: { items: UserRestrictions[] }) => void = () => {}
    saveUsersMock.mockReturnValue(new Promise((resolve) => { answer = resolve }))
    renderPeople()
    await screen.findByText('Ann')
    fireEvent.click(box('Ann', 'Forbid creating'))
    fireEvent.click(screen.getByRole('button', { name: 'Save' }))
    await waitFor(() => expect(saveUsersMock).toHaveBeenCalledTimes(1))

    fireEvent.click(box('Ann', 'Forbid editing'))
    fireEvent.click(box('Bob', 'Forbid reading'))
    answer({ items: [ann] })

    await waitFor(() => expect(screen.queryByText('Bob')).not.toBeInTheDocument())
    expect(box('Ann', 'Forbid editing')).toBeChecked()
    saveUsersMock.mockResolvedValue({ items: [ann] })
    fireEvent.click(screen.getByRole('button', { name: 'Save' }))
    await waitFor(() => expect(saveUsersMock).toHaveBeenCalledTimes(2))
    expect(saveUsersMock.mock.calls[1][0].items.map((item: { id: number }) => item.id)).toEqual([ann.id])
  })

  it('keeps "Back to group" pressed while the save of the same person is under way', async () => {
    let answer: (list: { items: UserRestrictions[] }) => void = () => {}
    saveUsersMock.mockReturnValue(new Promise((resolve) => { answer = resolve }))
    renderPeople()
    await screen.findByText('Ann')
    fireEvent.click(box('Ann', 'Forbid creating'))
    fireEvent.click(screen.getByRole('button', { name: 'Save' }))
    await waitFor(() => expect(saveUsersMock).toHaveBeenCalledTimes(1))

    fireEvent.click(within(rowOf('Ann')).getByRole('button', { name: 'Back to group' }))
    answer({ items: [{ ...ann, actions: { ...ann.actions, create: state(true, false, true) } }, bob, cara] })

    await waitFor(() => expect(screen.getByRole('button', { name: 'Save' })).toBeEnabled())
    expect(box('Ann', 'Forbid creating')).not.toBeChecked()
  })

  it('gives back the own state of the other three when reading is reopened for the person', async () => {
    renderPeople()
    await screen.findByText('Bob')
    expect(box('Bob', 'Forbid creating')).toBeDisabled()

    fireEvent.click(box('Bob', 'Forbid reading'))

    expect(box('Bob', 'Forbid reading')).not.toBeChecked()
    expect(box('Bob', 'Forbid creating')).not.toBeChecked()
    expect(box('Bob', 'Forbid creating')).toBeEnabled()
    expect(box('Bob', 'Forbid editing')).not.toBeChecked()
    expect(box('Bob', 'Forbid deleting')).toBeChecked()
  })

  it('saves only the changed rows with the four keys always present', async () => {
    saveUsersMock.mockResolvedValue({ items: [ann, bob, cara] })
    renderPeople()
    await screen.findByText('Ann')

    fireEvent.click(box('Ann', 'Forbid creating'))
    fireEvent.click(screen.getByRole('button', { name: 'Save' }))

    await waitFor(() =>
      expect(saveUsersMock).toHaveBeenCalledWith({ items: [{ id: 10, overrides: { ...NONE, create: true } }] }),
    )
  })

  it('"Back to group" clears the four settings of the row and is off when there are none', async () => {
    saveUsersMock.mockResolvedValue({ items: [ann, bob, cara] })
    renderPeople()
    await screen.findByText('Cara')
    expect(within(rowOf('Ann')).getByRole('button', { name: 'Back to group' })).toBeDisabled()

    fireEvent.click(within(rowOf('Cara')).getByRole('button', { name: 'Back to group' }))

    expect(box('Cara', 'Forbid creating')).not.toBeChecked()
    expect(within(rowOf('Cara')).queryByText(MARK)).not.toBeInTheDocument()
    fireEvent.click(screen.getByRole('button', { name: 'Save' }))
    await waitFor(() => expect(saveUsersMock).toHaveBeenCalledWith({ items: [{ id: 12, overrides: NONE }] }))
  })

  it('searches by name and filters on the own settings only', async () => {
    renderPeople()
    await screen.findByText('Ann')

    fireEvent.click(screen.getByRole('checkbox', { name: 'Only own settings' }))
    expect(screen.queryByText('Ann')).not.toBeInTheDocument()
    expect(screen.getByText('Cara')).toBeInTheDocument()

    fireEvent.click(screen.getByRole('checkbox', { name: 'Only own settings' }))
    fireEvent.change(screen.getByRole('searchbox', { name: 'Search by name' }), { target: { value: 'bo' } })
    expect(screen.queryByText('Ann')).not.toBeInTheDocument()
    expect(screen.getByText('Bob')).toBeInTheDocument()
  })

  it('asks before leaving with unsaved edits made in this tab', async () => {
    const { router, confirm } = renderPeople()
    await screen.findByText('Ann')

    fireEvent.click(box('Ann', 'Forbid creating'))
    await router.navigate('/elsewhere')

    await waitFor(() => expect(confirm).toHaveBeenCalledWith(expect.objectContaining({ title: 'Unsaved changes' })))
  })
})
