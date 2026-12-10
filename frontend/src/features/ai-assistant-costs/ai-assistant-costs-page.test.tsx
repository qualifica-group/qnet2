import { beforeEach, describe, expect, it, vi } from 'vitest'
import type { ReactNode } from 'react'
import { fireEvent, render, screen, waitFor, within } from '@testing-library/react'
import { MemoryRouter, Route, Routes } from 'react-router-dom'
import { QueryClient, QueryClientProvider } from '@tanstack/react-query'
import i18n from '@/i18n'
import { MigrationRouteGuard } from '@/features/migrations/migration-route-guard'
import AiAssistantCostsPage from '@/features/ai-assistant-costs/ai-assistant-costs-page'
import { currentMonthPeriod } from '@/features/ai-assistant-costs/period'
import type { AiCostReport } from '@/features/ai-assistant-costs/types'

/** Spec 0433: the super-admin costs page. The API module is mocked. */

const fetchReportMock = vi.fn()
const hasRoleMock = vi.fn()

vi.mock('@/features/ai-assistant-costs/api', () => ({
  fetchAiCostReport: (period: unknown) => fetchReportMock(period),
}))
vi.mock('@/routes/breadcrumbs', () => ({ AppBreadcrumbs: () => null }))
vi.mock('@/features/auth/use-abilities', () => ({
  useAbilities: () => ({ can: () => false, hasRole: (role: string) => hasRoleMock(role), roles: [], isLoading: false }),
}))
// recharts needs layout: the charts are covered by their own tests.
vi.mock('@/components/ui/trend-line-chart', () => ({
  TrendLineChart: ({ title, months, series }: { title: string; months: string[]; series: { label: string }[] }) => (
    <div role="img" aria-label={title}>{months.join(',')}|{series.map((item) => item.label).join(',')}</div>
  ),
}))
vi.mock('@/components/ui/report-stacked-column-chart', () => ({
  ReportStackedColumnChart: ({ title, categories, series }: { title: string; categories: string[]; series: { label: string; values: number[] }[] }) => (
    <div role="img" aria-label={title}>{categories.join(',')}|{series.map((item) => `${item.label}:${item.values.join('/')}`).join(',')}</div>
  ),
}))
vi.mock('@/features/appearance/ui-scale-context', () => ({ useUiScale: () => ({ factor: 1 }) }))
// AG Grid draws nothing in jsdom (no layout): a stub prints each row through the real column definitions.
vi.mock('ag-grid-react', () => ({
  AgGridReact: ({ rowData, columnDefs }: { rowData: Record<string, unknown>[]; columnDefs: { field: string; valueFormatter?: (p: { value: unknown }) => string }[] }) => (
    <table>
      <tbody>
        {rowData.map((row, index) => (
          <tr key={index}>
            {columnDefs.map((column) => (
              <td key={column.field}>{column.valueFormatter ? column.valueFormatter({ value: row[column.field] }) : String(row[column.field])}</td>
            ))}
          </tr>
        ))}
      </tbody>
    </table>
  ),
}))
vi.mock('@/components/ui/report-bar-chart', () => ({
  ReportBarChart: ({ title, points }: { title: string; points: { label: string }[] }) => (
    <div role="img" aria-label={title} data-chart="bar">{points.map((point) => point.label).join(',')}</div>
  ),
}))

const report: AiCostReport = {
  period: { from: '2026-11-01', to: '2026-11-26' },
  totals: {
    cost_usd: '1.750000000000',
    requests: 12,
    input_tokens: 3400,
    output_tokens: 560,
    cache_read_tokens: 100,
    reasoning_tokens: 20,
  },
  by_day: [
    { date: '2026-11-01', cost_usd: '1.500000000000', requests: 10 },
    { date: '2026-11-26', cost_usd: '0.250000000000', requests: 2 },
  ],
  daily: [
    { date: '2026-11-01', cost_usd: '1.500000000000', moving_average_usd: '1.500000000000', completed: 3, failed: 1, limit_reached: 0 },
    { date: '2026-11-02', cost_usd: '0.000000000000', moving_average_usd: '0.750000000000', completed: 0, failed: 0, limit_reached: 2 },
  ],
  average_cost_per_request_usd: '0.291666666666',
  by_function: [
    { business_function_id: 3, name: 'Sales', cost_usd: '1.200000000000', requests: 8, previous_cost_usd: '0.900000000000' },
    { business_function_id: null, name: null, cost_usd: '0.550000000000', requests: 4, previous_cost_usd: '0.000000000000' },
  ],
  by_user: [
    { user_id: 1, name: 'Ada Admin', cost_usd: '1.500000000000', requests: 10, input_tokens: 3000, output_tokens: 500 },
    { user_id: 9, name: null, cost_usd: '0.250000000000', requests: 2, input_tokens: 400, output_tokens: 60 },
  ],
  by_model: [{ model_id: 'acme/text-pro', cost_usd: '1.750000000000', requests: 12, input_tokens: 3400, output_tokens: 560 }],
  caps: { month: '2026-11', spent_total_usd: '12.340000000000', spend_cap_total_usd: '100.000000000000', spend_cap_person_usd: null },
}

function wrapper({ children }: { children: ReactNode }) {
  const client = new QueryClient({ defaultOptions: { queries: { retry: false } } })
  return (
    <QueryClientProvider client={client}>
      <MemoryRouter initialEntries={['/dev/ai-assistant-costs']}>
        <Routes>
          <Route element={<MigrationRouteGuard />}>
            <Route path="/dev/ai-assistant-costs" element={children} />
          </Route>
          <Route path="/dashboard" element={<p>dashboard</p>} />
        </Routes>
      </MemoryRouter>
    </QueryClientProvider>
  )
}

describe('AiAssistantCostsPage', () => {
  beforeEach(async () => {
    await i18n.changeLanguage('en')
    vi.clearAllMocks()
    hasRoleMock.mockReturnValue(true)
    fetchReportMock.mockResolvedValue(report)
  })

  it('redirects a user without the super-admin role and calls no endpoint', async () => {
    hasRoleMock.mockReturnValue(false)

    render(<AiAssistantCostsPage />, { wrapper })

    expect(await screen.findByText('dashboard')).toBeInTheDocument()
    expect(fetchReportMock).not.toHaveBeenCalled()
  })

  it('asks for the current month first and shows totals, charts and tables with dollar figures', async () => {
    render(<AiAssistantCostsPage />, { wrapper })

    expect(await screen.findByText('Cost in the period')).toBeInTheDocument()
    expect(screen.getAllByText('1,75 $').length).toBeGreaterThan(0)
    expect(fetchReportMock).toHaveBeenCalledWith(currentMonthPeriod())
    expect(screen.getAllByText('3,400').length).toBeGreaterThan(0)
    expect(screen.getByRole('img', { name: 'Cost per day' })).toHaveTextContent('2026-11-01,2026-11-02|Cost,7-day moving average')
    expect(screen.getByRole('img', { name: 'Cost per business function' })).toHaveTextContent('Sales,No function')
    expect(screen.getByRole('img', { name: 'Cost per model' })).toHaveTextContent('acme/text-pro')
    const byFunction = screen.getByRole('region', { name: 'By business function' })
    expect(within(byFunction).getByText('No function')).toBeInTheDocument()
    expect(within(byFunction).getByText('0,55 $')).toBeInTheDocument()
    expect(screen.getByText('Person no longer present')).toBeInTheDocument()
    expect(within(screen.getByRole('region', { name: 'By model' })).getByText('acme/text-pro')).toBeInTheDocument()
    expect(screen.getByText('12,34 $')).toBeInTheDocument()
    expect(screen.getByText('No cap')).toBeInTheDocument()
  })

  it('shows requests per day by outcome, the period split and the average cost per request', async () => {
    render(<AiAssistantCostsPage />, { wrapper })

    expect(await screen.findByRole('img', { name: 'Requests per day by outcome' })).toHaveTextContent('2026-11-01,2026-11-02|Completed:3/0,Failed:1/0,Limit reached:0/2')
    const split = screen.getByRole('region', { name: 'Requests by outcome' })
    expect(within(split).getByText('Completed')).toBeInTheDocument()
    expect(within(split).getByText('Limit reached')).toBeInTheDocument()
    expect(screen.getByText('Average cost per request')).toBeInTheDocument()
    expect(screen.getByText('0,2917 $')).toBeInTheDocument()
    expect(screen.queryByText('0,291666666666 $')).not.toBeInTheDocument()
  })

  it('shows the totals from the full-precision costs, not the sum of the rounded rows', async () => {
    fetchReportMock.mockResolvedValue({
      ...report,
      totals: { ...report.totals, cost_usd: '0.062488000000' },
      by_function: [
        { business_function_id: 3, name: 'Sales', cost_usd: '0.031244000000', requests: 4, previous_cost_usd: '0.000000000000' },
        { business_function_id: 4, name: 'Support', cost_usd: '0.031244000000', requests: 4, previous_cost_usd: '0.000000000000' },
      ],
    })
    render(<AiAssistantCostsPage />, { wrapper })

    const byFunction = await screen.findByRole('region', { name: 'By business function' })
    expect(within(byFunction).getAllByText('0,0312 $')).toHaveLength(2)
    expect(screen.getAllByText('0,0625 $').length).toBeGreaterThan(0)
    expect(screen.queryByText('0,0624 $')).not.toBeInTheDocument()
  })

  it('draws the cost per function as bars when fewer than 3 functions, as a rose from 3 on', async () => {
    const { unmount } = render(<AiAssistantCostsPage />, { wrapper })
    expect(await screen.findByRole('img', { name: 'Cost per business function' })).toHaveAttribute('data-chart', 'bar')
    unmount()

    fetchReportMock.mockResolvedValue({
      ...report,
      by_function: [...report.by_function, { business_function_id: 4, name: 'Support', cost_usd: '0.100000000000', requests: 1, previous_cost_usd: '0.200000000000' }],
    })
    render(<AiAssistantCostsPage />, { wrapper })
    const rose = await screen.findByRole('group', { name: 'Cost per business function' })
    expect(within(rose).getByRole('img', { name: 'Sales: 1,20\u00a0$, 64.9%, Previous period: 0,90\u00a0$' })).toBeInTheDocument()
    expect(within(rose).getByRole('img', { name: /^No function: 0,55\u00a0\$/ })).toBeInTheDocument()
    expect(within(rose).getByText('1,85 $')).toBeInTheDocument()
    expect(screen.queryByRole('img', { name: 'Cost per business function' })).not.toBeInTheDocument()
  })

  it('keeps the tile labels readable: at most 4 tiles per row on wide screens', async () => {
    render(<AiAssistantCostsPage />, { wrapper })

    const tiles = (await screen.findByRole('region', { name: 'Cost in the period' })).className
    expect(tiles).not.toContain('xl:grid-cols-7')
  })

  it('calls a request a turn and labels the counts of model calls as such', async () => {
    render(<AiAssistantCostsPage />, { wrapper })

    await screen.findByText('Average cost per request')
    expect(screen.getByText('Model calls')).toBeInTheDocument()
    expect(screen.queryByText('Requests')).not.toBeInTheDocument()
  })

  it('shows only the 10 most expensive people', async () => {
    fetchReportMock.mockResolvedValue({
      ...report,
      by_user: Array.from({ length: 12 }, (_, index) => ({
        user_id: index + 1, name: `Person ${index + 1}`, cost_usd: '1.000000000000', requests: 1, input_tokens: 1, output_tokens: 1,
      })),
    })

    render(<AiAssistantCostsPage />, { wrapper })

    const byUser = await screen.findByRole('region', { name: 'Top 10 people by cost' })
    expect(within(byUser).getAllByRole('row')).toHaveLength(10)
    expect(within(byUser).getByText('Person 10')).toBeInTheDocument()
    expect(within(byUser).queryByText('Person 11')).not.toBeInTheDocument()
  })

  it('says so with fixed texts when the period has no cost and no request', async () => {
    fetchReportMock.mockResolvedValue({
      ...report,
      totals: { ...report.totals, cost_usd: '0.000000000000', requests: 0 },
      by_day: [], daily: [], by_function: [], by_user: [], by_model: [], average_cost_per_request_usd: null,
    })

    render(<AiAssistantCostsPage />, { wrapper })

    expect(await screen.findAllByText('Nothing to show for this period.')).toHaveLength(3)
    expect(screen.getAllByText('No request in this period.').length).toBeGreaterThan(0)
    expect(screen.getByText('No data')).toBeInTheDocument()
  })

  it('draws no line and no columns for a period without cost and without request, even if the backend sends every day at zero', async () => {
    fetchReportMock.mockResolvedValue({
      ...report,
      totals: { ...report.totals, cost_usd: '0.000000000000', requests: 0 },
      by_day: [],
      daily: report.daily.map((day) => ({ ...day, cost_usd: '0.000000000000', moving_average_usd: '0.000000000000', completed: 0, failed: 0, limit_reached: 0 })),
      average_cost_per_request_usd: null,
    })

    render(<AiAssistantCostsPage />, { wrapper })

    expect(await screen.findByRole('img', { name: 'Cost per day' })).not.toHaveTextContent('2026-11-01')
    expect(screen.getByRole('img', { name: 'Requests per day by outcome' })).not.toHaveTextContent('2026-11-01')
  })

  it('asks again when the period changes and never when it is inverted', async () => {
    render(<AiAssistantCostsPage />, { wrapper })
    await screen.findByText('Cost in the period')

    fireEvent.change(screen.getByLabelText('From'), { target: { value: '2026-10-01' } })
    await waitFor(() => expect(fetchReportMock).toHaveBeenLastCalledWith({ ...currentMonthPeriod(), from: '2026-10-01' }))

    const calls = fetchReportMock.mock.calls.length
    fireEvent.change(screen.getByLabelText('To'), { target: { value: '2026-09-01' } })

    expect(await screen.findByText('The start date cannot be after the end date.')).toBeInTheDocument()
    expect(fetchReportMock).toHaveBeenCalledTimes(calls)
  })

  it('tells the costs could not be loaded', async () => {
    fetchReportMock.mockRejectedValue(new Error('403'))

    render(<AiAssistantCostsPage />, { wrapper })

    expect(await screen.findByText('The costs could not be loaded.')).toBeInTheDocument()
  })
})
