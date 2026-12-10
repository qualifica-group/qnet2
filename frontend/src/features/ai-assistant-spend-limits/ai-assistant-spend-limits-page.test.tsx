import { beforeEach, describe, expect, it, vi } from 'vitest'
import { fireEvent, render, screen, waitFor, within } from '@testing-library/react'
import { RouterProvider, createMemoryRouter } from 'react-router-dom'
import { QueryClient, QueryClientProvider } from '@tanstack/react-query'
import i18n from '@/i18n'
import { ConfirmContext, type ConfirmFn } from '@/components/confirm-dialog-context'
import AiAssistantSpendLimitsPage from '@/features/ai-assistant-spend-limits/ai-assistant-spend-limits-page'
import type { CompanySpendLimit } from '@/features/ai-assistant-spend-limits/types'

/** Spec 0458, "Company" tab. The API module is mocked; the contract is the frozen one of the spec. */

const fetchCompanyMock = vi.fn()
const saveCompanyMock = vi.fn()
const resetCompanyMock = vi.fn()

vi.mock('@/features/ai-assistant-spend-limits/api', () => ({
  fetchCompanySpendLimit: () => fetchCompanyMock(),
  saveCompanySpendLimit: (payload: unknown) => saveCompanyMock(payload),
  resetCompanySpendLimit: () => resetCompanyMock(),
  fetchFunctionSpendLimits: vi.fn(),
  saveFunctionSpendLimits: vi.fn(),
  resetFunctionSpendLimit: vi.fn(),
  fetchUserSpendLimits: vi.fn(),
  saveUserSpendLimits: vi.fn(),
  resetUserSpendLimit: vi.fn(),
}))
vi.mock('@/routes/breadcrumbs', () => ({ AppBreadcrumbs: () => null }))

const author = { id: 1, name: 'Ada Admin' }
const company: CompanySpendLimit = {
  period: 'weekly',
  period_started_at: '2026-12-06T23:00:00Z',
  next_reset_at: '2026-12-13T23:00:00Z',
  amount_usd: '100.00',
  spent_usd: '12.50',
  reset_at: '2026-12-08T09:30:00Z',
  reset_by: author,
}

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

const amountField = () => screen.getByRole('textbox', { name: 'Company-wide spend limit' })

beforeEach(async () => {
  await i18n.changeLanguage('en')
  fetchCompanyMock.mockReset().mockResolvedValue(company)
  saveCompanyMock.mockReset()
  resetCompanyMock.mockReset()
})

describe('Company tab', () => {
  it('shows the limit, the period, what was spent, the next reset in Italian time and the last reset', async () => {
    renderPage()

    expect(await screen.findByDisplayValue('100,00')).toBe(amountField())
    expect(screen.getByRole('radio', { name: 'Weekly' })).toBeChecked()
    expect(screen.getByText(/12,50/)).toBeInTheDocument()
    expect(screen.getByText(/14 Dec 2026.*00:00.*Italian time/)).toBeInTheDocument()
    expect(screen.getByText(/Ada Admin/)).toBeInTheDocument()
    expect(screen.getByRole('tab', { name: 'Company' })).toBeInTheDocument()
    expect(screen.getByRole('tab', { name: 'Functions' })).toBeInTheDocument()
    expect(screen.getByRole('tab', { name: 'People' })).toBeInTheDocument()
  })

  it('saves the period and the amount together, and shows what the server answers', async () => {
    saveCompanyMock.mockResolvedValue({ ...company, period: 'daily', amount_usd: '12.50', next_reset_at: '2026-12-10T23:00:00Z' })
    renderPage()
    await screen.findByDisplayValue('100,00')
    expect(screen.getByRole('button', { name: 'Save' })).toBeDisabled()

    fireEvent.click(screen.getByRole('radio', { name: 'Daily' }))
    fireEvent.change(amountField(), { target: { value: '12,5' } })
    fireEvent.click(screen.getByRole('button', { name: 'Save' }))

    await waitFor(() => expect(saveCompanyMock).toHaveBeenCalledWith({ period: 'daily', amount_usd: '12.50' }))
    expect(await screen.findByDisplayValue('12,50')).toBeInTheDocument()
    expect(screen.getByText(/11 Dec 2026.*00:00/)).toBeInTheDocument()
    expect(screen.getByRole('button', { name: 'Save' })).toBeDisabled()
  })

  it('sends an empty amount as no limit and accepts zero', async () => {
    saveCompanyMock.mockResolvedValue(company)
    renderPage()
    await screen.findByDisplayValue('100,00')

    fireEvent.change(amountField(), { target: { value: '' } })
    fireEvent.click(screen.getByRole('button', { name: 'Save' }))
    await waitFor(() => expect(saveCompanyMock).toHaveBeenLastCalledWith({ period: 'weekly', amount_usd: null }))

    fireEvent.change(amountField(), { target: { value: '0' } })
    fireEvent.click(screen.getByRole('button', { name: 'Save' }))
    await waitFor(() => expect(saveCompanyMock).toHaveBeenLastCalledWith({ period: 'weekly', amount_usd: '0.00' }))
  })

  it('reports an invalid amount beside the field and does not save it', async () => {
    renderPage()
    await screen.findByDisplayValue('100,00')

    fireEvent.change(amountField(), { target: { value: '-3' } })

    expect(amountField()).toBeInvalid()
    expect(screen.getByRole('alert')).toHaveTextContent('Enter an amount in dollars')
    expect(amountField()).toHaveAccessibleDescription(/Enter an amount in dollars/)
    expect(screen.getByRole('button', { name: 'Save' })).toBeDisabled()
    expect(saveCompanyMock).not.toHaveBeenCalled()
  })

  it('asks before resetting, resets only on yes, and leaves the amount being typed alone', async () => {
    resetCompanyMock.mockResolvedValue({ ...company, spent_usd: '0.00', reset_at: '2026-12-10T10:00:00Z', reset_by: { id: 2, name: 'Bea Boss' } })
    renderPage()
    await screen.findByDisplayValue('100,00')
    fireEvent.change(amountField(), { target: { value: '55' } })

    fireEvent.click(screen.getByRole('button', { name: 'Reset now: the whole company' }))
    fireEvent.click(within(await screen.findByRole('alertdialog')).getByRole('button', { name: 'Cancel' }))
    expect(resetCompanyMock).not.toHaveBeenCalled()

    fireEvent.click(screen.getByRole('button', { name: 'Reset now: the whole company' }))
    fireEvent.click(within(await screen.findByRole('alertdialog')).getByRole('button', { name: 'Reset now' }))

    await waitFor(() => expect(resetCompanyMock).toHaveBeenCalledTimes(1))
    expect(await screen.findByText(/Bea Boss/)).toBeInTheDocument()
    expect(screen.getByText(/0,00/)).toBeInTheDocument()
    expect(amountField()).toHaveValue('55')
    expect(saveCompanyMock).not.toHaveBeenCalled()
  })

  it('sends a save after the reset that is still running, so the older answer cannot bring back the old amount', async () => {
    let finishReset: (value: CompanySpendLimit) => void = () => {}
    resetCompanyMock.mockReturnValue(new Promise((resolve) => (finishReset = resolve)))
    saveCompanyMock.mockResolvedValue({ ...company, amount_usd: '7.00' })
    renderPage()
    await screen.findByDisplayValue('100,00')

    fireEvent.click(screen.getByRole('button', { name: 'Reset now: the whole company' }))
    fireEvent.click(within(await screen.findByRole('alertdialog')).getByRole('button', { name: 'Reset now' }))
    await waitFor(() => expect(resetCompanyMock).toHaveBeenCalledTimes(1))
    fireEvent.change(amountField(), { target: { value: '7' } })
    fireEvent.click(screen.getByRole('button', { name: 'Save' }))

    await new Promise((resolve) => setTimeout(resolve, 50))
    expect(saveCompanyMock).not.toHaveBeenCalled()
    expect(screen.getByRole('button', { name: 'Saving…' })).toBeDisabled()

    finishReset(company)
    await waitFor(() => expect(saveCompanyMock).toHaveBeenCalledWith({ period: 'weekly', amount_usd: '7.00' }))
    expect(await screen.findByDisplayValue('7,00')).toBeInTheDocument()
  })

  it('says nobody reset the spending by hand when there is no reset', async () => {
    fetchCompanyMock.mockResolvedValue({ ...company, reset_at: null, reset_by: null })
    renderPage()

    expect(await screen.findByText('Never reset by hand')).toBeInTheDocument()
  })

  it('still shows the date of the reset when the person who did it was deleted', async () => {
    fetchCompanyMock.mockResolvedValue({ ...company, reset_at: '2026-12-08T09:30:00Z', reset_by: null })
    renderPage()

    expect(await screen.findByText(/Last reset: 8 Dec 2026/)).toBeInTheDocument()
    expect(screen.queryByText('Never reset by hand')).not.toBeInTheDocument()
  })

  it('asks before leaving with unsaved edits, and not without them', async () => {
    const { router, confirm } = renderPage(vi.fn<ConfirmFn>().mockResolvedValue(false))
    await screen.findByDisplayValue('100,00')

    await router.navigate('/elsewhere')
    await waitFor(() => expect(router.state.location.pathname).toBe('/elsewhere'))
    expect(confirm).not.toHaveBeenCalled()

    await router.navigate('/dev/ai-assistant-spend-limits')
    await screen.findByDisplayValue('100,00')
    fireEvent.change(amountField(), { target: { value: '7' } })
    await router.navigate('/elsewhere')

    await waitFor(() => expect(confirm).toHaveBeenCalledWith(expect.objectContaining({ title: 'Unsaved changes' })))
    expect(router.state.location.pathname).toBe('/dev/ai-assistant-spend-limits')
  })

  it('counts an invalid amount as an edit: leaving with it written asks first', async () => {
    const { router, confirm } = renderPage(vi.fn<ConfirmFn>().mockResolvedValue(false))
    await screen.findByDisplayValue('100,00')

    fireEvent.change(amountField(), { target: { value: '-3' } })
    await router.navigate('/elsewhere')

    await waitFor(() => expect(confirm).toHaveBeenCalledWith(expect.objectContaining({ title: 'Unsaved changes' })))
  })

  it('shows the loading error with an alert', async () => {
    fetchCompanyMock.mockRejectedValue(new Error('boom'))
    renderPage()

    expect(await screen.findByRole('alert')).toHaveTextContent('could not be loaded')
  })
})
