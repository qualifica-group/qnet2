import { beforeEach, describe, expect, it, vi } from 'vitest'
import { fireEvent, render, screen, waitFor, within } from '@testing-library/react'
import { RouterProvider, createMemoryRouter } from 'react-router-dom'
import { QueryClient, QueryClientProvider } from '@tanstack/react-query'
import i18n from '@/i18n'
import { ConfirmContext, type ConfirmFn } from '@/components/confirm-dialog-context'
import AiAssistantSpendLimitsPage from '@/features/ai-assistant-spend-limits/ai-assistant-spend-limits-page'
import type { CompanySpendLimit, FunctionSpendLimitRow, FunctionSpendLimits } from '@/features/ai-assistant-spend-limits/types'

/** Spec 0458, "Functions" tab. The API module is mocked; the contract is the frozen one of the spec. */

const fetchCompanyMock = vi.fn()
const fetchFunctionsMock = vi.fn()
const saveFunctionsMock = vi.fn()
const resetFunctionMock = vi.fn()

vi.mock('@/features/ai-assistant-spend-limits/api', () => ({
  fetchCompanySpendLimit: () => fetchCompanyMock(),
  saveCompanySpendLimit: vi.fn(),
  resetCompanySpendLimit: vi.fn(),
  fetchFunctionSpendLimits: () => fetchFunctionsMock(),
  saveFunctionSpendLimits: (payload: unknown) => saveFunctionsMock(payload),
  resetFunctionSpendLimit: (id: number) => resetFunctionMock(id),
  fetchUserSpendLimits: vi.fn(),
  saveUserSpendLimits: vi.fn(),
  resetUserSpendLimit: vi.fn(),
}))
vi.mock('@/routes/breadcrumbs', () => ({ AppBreadcrumbs: () => null }))
vi.mock('@/features/appearance/ui-scale-context', () => ({ useUiScale: () => ({ factor: 1 }) }))
vi.mock('ag-grid-react', async () => ({ AgGridReact: (await import('@/features/ai-assistant-restrictions/ai-restriction-test-stubs')).GridStub }))

const author = { id: 1, name: 'Ada Admin' }
const company: CompanySpendLimit = {
  period: 'monthly',
  period_started_at: '2026-11-30T23:00:00Z',
  next_reset_at: '2026-12-31T23:00:00Z',
  amount_usd: null,
  spent_usd: '0.00',
  reset_at: null,
  reset_by: null,
}

function functionRow(overrides: Partial<FunctionSpendLimitRow> & Pick<FunctionSpendLimitRow, 'id' | 'name'>): FunctionSpendLimitRow {
  return {
    type: null,
    members_count: 0,
    amount_usd: null,
    member_amount_usd: null,
    spent_usd: '0.00',
    reset_at: null,
    reset_by: null,
    updated_at: null,
    updated_by: null,
    ...overrides,
  }
}

const sales = functionRow({ id: 1, name: 'Sales', type: 'business_unit', members_count: 4, amount_usd: '50.00', member_amount_usd: '10.00', spent_usd: '12.50' })
const support = functionRow({ id: 2, name: 'Support', type: 'business_service', members_count: 2, reset_at: '2026-12-08T09:30:00Z', reset_by: author })
const admin = functionRow({ id: 3, name: 'Administration' })

const reading = (items: FunctionSpendLimitRow[], period: FunctionSpendLimits['period'] = 'weekly'): FunctionSpendLimits => ({
  period,
  period_started_at: '2026-12-06T23:00:00Z',
  next_reset_at: '2026-12-13T23:00:00Z',
  items,
})

function renderPage(confirm: ConfirmFn = vi.fn<ConfirmFn>().mockResolvedValue(true)) {
  const router = createMemoryRouter(
    [
      { path: '/dev/ai-assistant-spend-limits', element: <AiAssistantSpendLimitsPage /> },
      { path: '/elsewhere', element: <p>elsewhere</p> },
    ],
    { initialEntries: ['/dev/ai-assistant-spend-limits'] },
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

async function openFunctions() {
  fireEvent.mouseDown(await screen.findByRole('tab', { name: 'Functions' }))
  await screen.findByRole('textbox', { name: 'Sales — Whole function' })
}

const wholeBox = (name: string) => screen.getByRole('textbox', { name: `${name} — Whole function` })
const personBox = (name: string) => screen.getByRole('textbox', { name: `${name} — Each of its people` })

beforeEach(async () => {
  await i18n.changeLanguage('en')
  fetchCompanyMock.mockReset().mockResolvedValue(company)
  fetchFunctionsMock.mockReset().mockResolvedValue(reading([sales, support, admin]))
  saveFunctionsMock.mockReset()
  resetFunctionMock.mockReset()
})

describe('Functions tab', () => {
  it('lists each function with type, people, both amounts, spending and resets, and says the two rules above the grid', async () => {
    renderPage()
    await openFunctions()

    expect(screen.getByRole('radio', { name: 'Weekly' })).toBeChecked()
    expect(screen.getByText(/highest personal amount/)).toBeInTheDocument()
    expect(wholeBox('Sales')).toHaveValue('50,00')
    expect(personBox('Sales')).toHaveValue('10,00')
    expect(wholeBox('Support')).toHaveValue('')
    expect(screen.getByText('Business Unit')).toBeInTheDocument()
    expect(screen.getByText('Service')).toBeInTheDocument()
    expect(screen.getByText('No type')).toBeInTheDocument()
    expect(screen.getByText(/12,50/)).toBeInTheDocument()
    expect(screen.getAllByText(/14 Dec 2026.*00:00/)).toHaveLength(3)
    expect(screen.getByText(/Ada Admin, .*Dec 2026/)).toBeInTheDocument()
    expect(screen.getAllByText('Never reset by hand')).toHaveLength(2)
  })

  it('sends only the rows that changed, with both amounts of the row and the period', async () => {
    saveFunctionsMock.mockResolvedValue(reading([sales, { ...support, amount_usd: '30.00' }, admin], 'daily'))
    renderPage()
    await openFunctions()
    const save = screen.getByRole('button', { name: 'Save' })
    expect(save).toBeDisabled()

    fireEvent.change(wholeBox('Support'), { target: { value: '30' } })
    fireEvent.click(screen.getByRole('radio', { name: 'Daily' }))
    expect(save).toBeEnabled()
    fireEvent.click(save)

    await waitFor(() => expect(saveFunctionsMock).toHaveBeenCalledTimes(1))
    expect(saveFunctionsMock).toHaveBeenCalledWith({ period: 'daily', items: [{ id: 2, amount_usd: '30.00', member_amount_usd: null }] })
    await waitFor(() => expect(screen.getByRole('button', { name: 'Save' })).toBeDisabled())
    expect(wholeBox('Support')).toHaveValue('30,00')
  })

  it('clears an amount to remove the limit, and an edit undone is not a change', async () => {
    renderPage()
    await openFunctions()

    fireEvent.change(personBox('Sales'), { target: { value: '' } })
    expect(screen.getByRole('button', { name: 'Save' })).toBeEnabled()
    fireEvent.change(personBox('Sales'), { target: { value: '10,00' } })
    expect(screen.getByRole('button', { name: 'Save' })).toBeDisabled()

    fireEvent.change(personBox('Sales'), { target: { value: '' } })
    saveFunctionsMock.mockResolvedValue(reading([{ ...sales, member_amount_usd: null }, support, admin]))
    fireEvent.click(screen.getByRole('button', { name: 'Save' }))
    await waitFor(() =>
      expect(saveFunctionsMock).toHaveBeenCalledWith({ period: 'weekly', items: [{ id: 1, amount_usd: '50.00', member_amount_usd: null }] }),
    )
  })

  it('does not save an invalid amount and says so beside the field', async () => {
    renderPage()
    await openFunctions()

    fireEvent.change(wholeBox('Support'), { target: { value: '-3' } })

    expect(wholeBox('Support')).toBeInvalid()
    expect(screen.getByRole('alert')).toHaveTextContent('Invalid amount: Support — Whole function. Enter an amount in dollars, for example 25 or 25,50.')
    expect(wholeBox('Support')).toHaveAccessibleDescription('Invalid amount: Support — Whole function. Enter an amount in dollars, for example 25 or 25,50.')
    expect(screen.getByRole('button', { name: 'Save' })).toBeDisabled()
  })

  it('filters by name and says when nothing matches', async () => {
    renderPage()
    await openFunctions()

    fireEvent.change(screen.getByRole('searchbox', { name: 'Search functions' }), { target: { value: 'supp' } })
    expect(screen.queryByRole('textbox', { name: 'Sales — Whole function' })).not.toBeInTheDocument()
    expect(wholeBox('Support')).toBeInTheDocument()

    fireEvent.change(screen.getByRole('searchbox', { name: 'Search functions' }), { target: { value: 'zzz' } })
    expect(screen.getByText('No function to show.')).toBeInTheDocument()
  })

  it('keeps the edits of a row hidden by the search', async () => {
    saveFunctionsMock.mockResolvedValue(reading([sales, support, admin]))
    renderPage()
    await openFunctions()
    fireEvent.change(wholeBox('Support'), { target: { value: '30' } })

    fireEvent.change(screen.getByRole('searchbox', { name: 'Search functions' }), { target: { value: 'sales' } })
    fireEvent.click(screen.getByRole('button', { name: 'Save' }))

    await waitFor(() => expect(saveFunctionsMock).toHaveBeenCalledWith({ period: 'weekly', items: [{ id: 2, amount_usd: '30.00', member_amount_usd: null }] }))
  })

  it('resets one function only after asking, and leaves the amounts being typed alone', async () => {
    resetFunctionMock.mockResolvedValue({ ...sales, spent_usd: '0.00', reset_at: '2026-12-10T10:00:00Z', reset_by: { id: 2, name: 'Bea Boss' } })
    renderPage()
    await openFunctions()
    fireEvent.change(wholeBox('Support'), { target: { value: '30' } })

    fireEvent.click(screen.getByRole('button', { name: 'Reset now: Sales' }))
    fireEvent.click(within(await screen.findByRole('alertdialog')).getByRole('button', { name: 'Cancel' }))
    expect(resetFunctionMock).not.toHaveBeenCalled()

    fireEvent.click(screen.getByRole('button', { name: 'Reset now: Sales' }))
    fireEvent.click(within(await screen.findByRole('alertdialog')).getByRole('button', { name: 'Reset now' }))

    await waitFor(() => expect(resetFunctionMock).toHaveBeenCalledWith(1))
    expect(await screen.findByText(/Bea Boss/)).toBeInTheDocument()
    expect(wholeBox('Support')).toHaveValue('30')
    expect(saveFunctionsMock).not.toHaveBeenCalled()
  })

  it('asks before leaving with unsaved edits, and not without them', async () => {
    const { router, confirm } = renderPage(vi.fn<ConfirmFn>().mockResolvedValue(false))
    await openFunctions()

    await router.navigate('/elsewhere')
    await waitFor(() => expect(router.state.location.pathname).toBe('/elsewhere'))
    expect(confirm).not.toHaveBeenCalled()

    await router.navigate('/dev/ai-assistant-spend-limits')
    await openFunctions()
    fireEvent.change(wholeBox('Support'), { target: { value: '7' } })
    await router.navigate('/elsewhere')

    await waitFor(() => expect(confirm).toHaveBeenCalledWith(expect.objectContaining({ title: 'Unsaved changes' })))
    expect(router.state.location.pathname).toBe('/dev/ai-assistant-spend-limits')
  })

  it('says so when there is no active function, and when the list cannot be loaded', async () => {
    fetchFunctionsMock.mockResolvedValue(reading([]))
    renderPage()
    fireEvent.mouseDown(await screen.findByRole('tab', { name: 'Functions' }))
    expect(await screen.findByText('No function to show.')).toBeInTheDocument()
  })

  it('shows the loading error with an alert', async () => {
    fetchFunctionsMock.mockRejectedValue(new Error('boom'))
    renderPage()
    fireEvent.mouseDown(await screen.findByRole('tab', { name: 'Functions' }))

    expect(await screen.findByRole('alert')).toHaveTextContent('could not be loaded')
  })
})
