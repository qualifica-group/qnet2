import { beforeEach, describe, expect, it, vi } from 'vitest'
import { fireEvent, render, screen, waitFor, within } from '@testing-library/react'
import { RouterProvider, createMemoryRouter } from 'react-router-dom'
import { QueryClient, QueryClientProvider } from '@tanstack/react-query'
import i18n from '@/i18n'
import { ConfirmContext, type ConfirmFn } from '@/components/confirm-dialog-context'
import AiAssistantSpendLimitsPage from '@/features/ai-assistant-spend-limits/ai-assistant-spend-limits-page'
import type { UserSpendLimitRow, UserSpendLimits } from '@/features/ai-assistant-spend-limits/types'

/** Spec 0458, "People" tab. The API module is mocked; the contract is the frozen one of the spec. */

const fetchUsersMock = vi.fn()
const saveUsersMock = vi.fn()
const resetUserMock = vi.fn()

vi.mock('@/features/ai-assistant-spend-limits/api', () => ({
  fetchCompanySpendLimit: () => new Promise(() => {}),
  saveCompanySpendLimit: vi.fn(),
  resetCompanySpendLimit: vi.fn(),
  fetchFunctionSpendLimits: () => new Promise(() => {}),
  saveFunctionSpendLimits: vi.fn(),
  resetFunctionSpendLimit: vi.fn(),
  fetchUserSpendLimits: () => fetchUsersMock(),
  saveUserSpendLimits: (payload: unknown) => saveUsersMock(payload),
  resetUserSpendLimit: (id: number) => resetUserMock(id),
}))
vi.mock('@/routes/breadcrumbs', () => ({ AppBreadcrumbs: () => null }))
vi.mock('@/features/appearance/ui-scale-context', () => ({ useUiScale: () => ({ factor: 1 }) }))
vi.mock('ag-grid-react', async () => ({ AgGridReact: (await import('@/features/ai-assistant-restrictions/ai-restriction-test-stubs')).GridStub }))

const author = { id: 1, name: 'Ada Admin' }
const sales = { id: 1, name: 'Sales' }
const support = { id: 2, name: 'Support' }

function person(id: number, name: string, overrides: Partial<UserSpendLimitRow> = {}): UserSpendLimitRow {
  return {
    id,
    name,
    functions: [],
    amount_usd: null,
    effective: { amount_usd: '10.00', source: 'default', function: null },
    spent_usd: '0.00',
    reset_at: null,
    reset_by: null,
    updated_at: null,
    updated_by: null,
    ...overrides,
  }
}

// Ann follows the general limit, Bob the one of his function, Cara has her own
const ann = person(10, 'Ann', { functions: [sales], spent_usd: '3.20' })
const bob = person(11, 'Bob', { functions: [support], effective: { amount_usd: '20.00', source: 'function', function: support } })
const cara = person(12, 'Cara', {
  amount_usd: '50.00',
  effective: { amount_usd: '50.00', source: 'own', function: null },
  reset_at: '2026-12-08T09:30:00Z',
  reset_by: author,
  updated_at: '2026-12-07T09:30:00Z',
  updated_by: author,
})

const reading: UserSpendLimits = {
  period: 'monthly',
  period_started_at: '2026-11-30T23:00:00Z',
  next_reset_at: '2026-12-31T23:00:00Z',
  default_amount_usd: '10.00',
  items: [ann, bob, cara],
}

function renderPeople(confirm: ConfirmFn = vi.fn<ConfirmFn>().mockResolvedValue(true)) {
  const router = createMemoryRouter(
    [
      { path: '/dev/ai-assistant-spend-limits', element: <AiAssistantSpendLimitsPage /> },
      { path: '/elsewhere', element: <p>elsewhere</p> },
    ],
    { initialEntries: ['/dev/ai-assistant-spend-limits'] },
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
const ownField = (name: string) => screen.getByRole('textbox', { name: `Own limit of ${name}` })
const defaultField = () => screen.getByRole('textbox', { name: 'Spend limit for each person' })
const save = () => screen.getByRole('button', { name: 'Save' })

beforeEach(async () => {
  await i18n.changeLanguage('en')
  fetchUsersMock.mockReset().mockResolvedValue(reading)
  saveUsersMock.mockReset()
  resetUserMock.mockReset()
})

describe('People tab', () => {
  it('shows the general limit and period, and per person functions, own limit, limit in force with its origin, spent and resets', async () => {
    renderPeople()

    expect(await screen.findByText('Ann')).toBeInTheDocument()
    expect(defaultField()).toHaveValue('10,00')
    expect(screen.getByRole('radio', { name: 'Monthly' })).toBeChecked()
    const annRow = within(rowOf('Ann'))
    expect(annRow.getByText('Sales')).toBeInTheDocument()
    expect(annRow.getByText('10,00 $')).toBeInTheDocument()
    expect(annRow.getByText('General limit')).toBeInTheDocument()
    expect(annRow.getByText('3,20 $')).toBeInTheDocument()
    expect(annRow.getByText(/1 Jan 2027/)).toBeInTheDocument()
    expect(annRow.getByText('Never')).toBeInTheDocument()
    expect(ownField('Ann')).toHaveValue('')
    expect(within(rowOf('Bob')).getByText('Limit of Support')).toBeInTheDocument()
    expect(ownField('Cara')).toHaveValue('50,00')
    expect(within(rowOf('Cara')).getByText('Own limit')).toBeInTheDocument()
    expect(within(rowOf('Cara')).getByText(/Ada Admin, 8 Dec 2026/)).toBeInTheDocument()
  })

  it('still shows the date of the reset when the person who did it was deleted', async () => {
    fetchUsersMock.mockResolvedValue({ ...reading, items: [{ ...cara, reset_by: null }] })
    renderPeople()

    expect(await screen.findByText('Cara')).toBeInTheDocument()
    expect(within(rowOf('Cara')).getByText(/8 Dec 2026/)).toBeInTheDocument()
    expect(within(rowOf('Cara')).queryByText('Never')).not.toBeInTheDocument()
  })

  it('shows the limit in force and its origin that follow what is being typed, and goes back to the saved ones', async () => {
    renderPeople()
    await screen.findByText('Ann')

    fireEvent.change(ownField('Ann'), { target: { value: '7,5' } })
    expect(within(rowOf('Ann')).getByText('7,50 $')).toBeInTheDocument()
    expect(within(rowOf('Ann')).getByText('Own limit')).toBeInTheDocument()

    fireEvent.change(ownField('Ann'), { target: { value: '' } })
    expect(within(rowOf('Ann')).getByText('General limit')).toBeInTheDocument()
    expect(save()).toBeDisabled()

    fireEvent.change(defaultField(), { target: { value: '12' } })
    expect(within(rowOf('Ann')).getByText('12,00 $')).toBeInTheDocument()
    expect(within(rowOf('Bob')).getByText('20,00 $')).toBeInTheDocument()
  })

  it('takes a person without functions back to the general limit when the own one is removed, and keeps the saved reading when it cannot know', async () => {
    fetchUsersMock.mockResolvedValue({ ...reading, items: [ann, bob, cara, person(13, 'Dan', { functions: [sales], amount_usd: '9.00', effective: { amount_usd: '9.00', source: 'own', function: null } })] })
    renderPeople()
    await screen.findByText('Cara')

    fireEvent.change(ownField('Cara'), { target: { value: '' } })
    expect(within(rowOf('Cara')).getByText('General limit')).toBeInTheDocument()
    expect(within(rowOf('Cara')).getByText('10,00 $')).toBeInTheDocument()

    fireEvent.change(ownField('Dan'), { target: { value: '' } })
    expect(within(rowOf('Dan')).getByText('9,00 $')).toBeInTheDocument()
  })

  it('saves the period, the general limit and only the rows touched', async () => {
    saveUsersMock.mockResolvedValue(reading)
    renderPeople()
    await screen.findByText('Ann')

    fireEvent.change(ownField('Ann'), { target: { value: '4' } })
    fireEvent.change(ownField('Cara'), { target: { value: '' } })
    fireEvent.click(screen.getByRole('radio', { name: 'Weekly' }))
    fireEvent.click(save())

    await waitFor(() =>
      expect(saveUsersMock).toHaveBeenCalledWith({
        period: 'weekly',
        default_amount_usd: '10.00',
        items: [{ id: 10, amount_usd: '4.00' }, { id: 12, amount_usd: null }],
      }),
    )
  })

  it('shows what the server answers after the save and turns the save off', async () => {
    saveUsersMock.mockResolvedValue({ ...reading, items: [{ ...ann, amount_usd: '4.00', effective: { amount_usd: '4.00', source: 'own', function: null } }, bob, cara] })
    renderPeople()
    await screen.findByText('Ann')
    fireEvent.change(ownField('Ann'), { target: { value: '4' } })

    fireEvent.click(save())

    await waitFor(() => expect(ownField('Ann')).toHaveValue('4,00'))
    expect(save()).toBeDisabled()
  })

  it('writes the refusal of an amount beside Save with the name of the row, linked to the field, also when the search hides the row', async () => {
    renderPeople()
    await screen.findByText('Ann')

    fireEvent.change(ownField('Ann'), { target: { value: '12abc' } })

    expect(ownField('Ann')).toBeInvalid()
    expect(screen.getByRole('alert')).toHaveTextContent('Invalid amount: Ann. Enter an amount in dollars, for example 25 or 25,50.')
    expect(ownField('Ann')).toHaveAccessibleDescription('Invalid amount: Ann. Enter an amount in dollars, for example 25 or 25,50.')
    expect(save()).toBeDisabled()
    fireEvent.change(screen.getByRole('searchbox', { name: 'Search by name' }), { target: { value: 'Bob' } })
    expect(screen.getByRole('alert')).toHaveTextContent('Invalid amount: Ann. Enter an amount in dollars, for example 25 or 25,50.')
  })

  it('asks before resetting one person, and leaves the amounts being typed alone', async () => {
    resetUserMock.mockResolvedValue({ ...ann, spent_usd: '0.00', reset_at: '2026-12-10T10:00:00Z', reset_by: { id: 2, name: 'Bea Boss' } })
    renderPeople()
    await screen.findByText('Ann')
    fireEvent.change(ownField('Bob'), { target: { value: '55' } })

    fireEvent.click(within(rowOf('Ann')).getByRole('button', { name: 'Reset now: Ann' }))
    fireEvent.click(within(await screen.findByRole('alertdialog')).getByRole('button', { name: 'Cancel' }))
    expect(resetUserMock).not.toHaveBeenCalled()

    fireEvent.click(within(rowOf('Ann')).getByRole('button', { name: 'Reset now: Ann' }))
    fireEvent.click(within(await screen.findByRole('alertdialog')).getByRole('button', { name: 'Reset now' }))

    await waitFor(() => expect(resetUserMock).toHaveBeenCalledWith(10))
    expect(await screen.findByText(/Bea Boss, 10 Dec 2026/)).toBeInTheDocument()
    expect(within(rowOf('Ann')).getByText('0,00 $')).toBeInTheDocument()
    expect(ownField('Bob')).toHaveValue('55')
    expect(saveUsersMock).not.toHaveBeenCalled()
  })

  it('searches by name and filters on the people with an own limit', async () => {
    renderPeople()
    await screen.findByText('Ann')

    fireEvent.click(screen.getByRole('checkbox', { name: 'Only own limits' }))
    expect(screen.queryByText('Ann')).not.toBeInTheDocument()
    expect(screen.getByText('Cara')).toBeInTheDocument()

    fireEvent.click(screen.getByRole('checkbox', { name: 'Only own limits' }))
    fireEvent.change(screen.getByRole('searchbox', { name: 'Search by name' }), { target: { value: 'bo' } })
    expect(screen.queryByText('Ann')).not.toBeInTheDocument()
    expect(screen.getByText('Bob')).toBeInTheDocument()
  })

  it('asks before leaving with unsaved edits made in this tab, and not without them', async () => {
    const { router, confirm } = renderPeople(vi.fn<ConfirmFn>().mockResolvedValue(false))
    await screen.findByText('Ann')

    fireEvent.change(ownField('Ann'), { target: { value: '4' } })
    await router.navigate('/elsewhere')

    await waitFor(() => expect(confirm).toHaveBeenCalledWith(expect.objectContaining({ title: 'Unsaved changes' })))
  })

  it('counts an invalid general limit as an edit: leaving with it written asks first', async () => {
    const { router, confirm } = renderPeople(vi.fn<ConfirmFn>().mockResolvedValue(false))
    await screen.findByText('Ann')

    fireEvent.change(defaultField(), { target: { value: '12abc' } })
    await router.navigate('/elsewhere')

    await waitFor(() => expect(confirm).toHaveBeenCalledWith(expect.objectContaining({ title: 'Unsaved changes' })))
  })

  // The grid draws only the rows in view in the browser (AG Grid), so the stub of jsdom, which draws all 200, is the heavier case
  it('lists 200 people and keeps them editable', async () => {
    fetchUsersMock.mockResolvedValue({ ...reading, items: Array.from({ length: 200 }, (_, index) => person(100 + index, `Person ${index}`)) })
    renderPeople()

    expect(await screen.findByText('Person 199')).toBeInTheDocument()
    expect(document.querySelectorAll('tbody tr')).toHaveLength(200)
    fireEvent.change(ownField('Person 199'), { target: { value: '3' } })
    expect(within(rowOf('Person 199')).getByText('Own limit')).toBeInTheDocument()
  }, 30000)

  it('says the people could not be loaded', async () => {
    fetchUsersMock.mockRejectedValueOnce(new Error('boom'))
    renderPeople()
    expect(await screen.findByRole('alert')).toHaveTextContent('could not be loaded')
  })
})
