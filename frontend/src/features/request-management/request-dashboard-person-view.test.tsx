import type { ReactNode } from 'react'
import { beforeAll, beforeEach, describe, expect, it, vi } from 'vitest'
import { fireEvent, render, screen, waitFor, within } from '@testing-library/react'
import { QueryClient, QueryClientProvider } from '@tanstack/react-query'
import { MemoryRouter } from 'react-router-dom'
import i18n from '@/i18n'
import { RequestDashboard } from '@/features/request-management/request-dashboard'
import { DASHBOARD_CATEGORIES, dashboardData } from '@/features/request-management/request-dashboard-fixtures'

/**
 * The "By person" view (user request 2026-12-04): one row per operator, every
 * category's columns side by side, driven through the same mocked contract
 * as `request-dashboard-tabs.test.tsx`.
 */

const fetchRequestManagementReportCategoriesMock = vi.fn()
// The saved-filters menu has its own test (spec 0454) and needs the confirm provider.
vi.mock('@/features/request-management/request-dashboard-saved-filters', () => ({
  DashboardSavedFilters: () => null,
}))

vi.mock('@/features/request-management/report-api', () => ({
  fetchRequestManagementReportCategories: (...args: unknown[]) =>
    fetchRequestManagementReportCategoriesMock(...args),
  fetchRequestManagementReportOperators: () => Promise.resolve([]),
  fetchRequestManagementReportSites: () => Promise.resolve([]),
  createRequestManagementReport: vi.fn(),
}))

vi.mock('@/features/auth/use-abilities', () => ({
  useAbilities: () => ({ can: () => true, isLoading: false }),
}))

const fetchRequestManagementDashboardMock = vi.fn()
vi.mock('@/features/request-management/dashboard-api', () => ({
  fetchRequestManagementDashboard: (...args: unknown[]) => fetchRequestManagementDashboardMock(...args),
}))

const fetchFormatRulesMock = vi.fn()
vi.mock('@/features/request-management/format-rules-api', async (importOriginal) => ({
  ...(await importOriginal<typeof import('@/features/request-management/format-rules-api')>()),
  fetchFormatRules: (...args: unknown[]) => fetchFormatRulesMock(...args),
}))

const RED = { key: 'red', fill: '#F8A3A3', text: '#7F1D1D' }
const GRAY = { key: 'gray', fill: '#D4D4D8', text: '#27272A' }

function operatorChart(categoryKey: string, points: Array<{ label: string; value: number }>) {
  return {
    id: `operator-${categoryKey}-phone_calls`,
    scope: 'operator' as const,
    indicator_key: 'phone_calls',
    indicator_label: 'N. Telefonate Effettuate',
    points,
  }
}

const TWO_CATEGORIES_WITH_OPERATORS = dashboardData({
  categories: [
    {
      key: 'gol',
      label: 'GOL',
      summary: [{ key: 'phone_calls', label: 'N. Telefonate Effettuate', value: 8 }],
      charts: [operatorChart('gol', [{ label: 'Zoe Bianchi', value: 6 }, { label: 'Ada Rossi', value: 2 }])],
    },
    {
      key: 'consulenza',
      label: 'Consulenza',
      summary: [{ key: 'phone_calls', label: 'N. Telefonate Effettuate', value: 4 }],
      charts: [operatorChart('consulenza', [{ label: 'Ada Rossi', value: 4 }])],
    },
  ],
})

beforeAll(async () => {
  await i18n.changeLanguage('en')
})

beforeEach(() => {
  window.localStorage.clear()
  fetchRequestManagementReportCategoriesMock.mockReset().mockResolvedValue(DASHBOARD_CATEGORIES)
  fetchRequestManagementDashboardMock.mockReset().mockResolvedValue(TWO_CATEGORIES_WITH_OPERATORS)
  fetchFormatRulesMock.mockReset().mockResolvedValue({ rules: [], columns: [], categories: [], colors: [RED, GRAY], max_rules: 200 })
})

function renderDashboard() {
  const client = new QueryClient({ defaultOptions: { queries: { retry: false } } })
  const wrapper = ({ children }: { children: ReactNode }) => (
    <QueryClientProvider client={client}>
      <MemoryRouter>{children}</MemoryRouter>
    </QueryClientProvider>
  )
  return render(<RequestDashboard />, { wrapper })
}

const operatorNames = (table: HTMLElement) =>
  within(table)
    .getAllByRole('rowheader')
    .map((cell) => cell.textContent?.replace(/^[A-Z]{1,2}/, ''))

describe('RequestDashboard by-person view', () => {
  it('opens on the category tabs', async () => {
    renderDashboard()

    expect(await screen.findByRole('button', { name: 'By category' })).toHaveAttribute('aria-pressed', 'true')
    expect(await screen.findByRole('tab', { name: 'Overview' })).toBeInTheDocument()
    expect(screen.queryByRole('table', { name: 'Statistics by person' })).not.toBeInTheDocument()
  })

  it('shows one row per person with a column per category and indicator', async () => {
    renderDashboard()
    fireEvent.click(await screen.findByRole('button', { name: 'By person' }))

    const table = await screen.findByRole('table', { name: 'Statistics by person' })
    expect(screen.queryByRole('tab', { name: 'Overview' })).not.toBeInTheDocument()
    expect(within(table).getByRole('columnheader', { name: 'GOL' })).toBeInTheDocument()
    expect(within(table).getByRole('columnheader', { name: /GOL - N\. Telefonate Effettuate/ })).toBeInTheDocument()
    expect(within(table).getByRole('columnheader', { name: /Consulenza - N\. Telefonate Effettuate/ })).toBeInTheDocument()

    // A to Z, each operator once, its categories on the same row; a missing category reads 0.
    expect(operatorNames(table)).toEqual(['Ada Rossi', 'Zoe Bianchi'])
    const zoe = within(table).getByRole('rowheader', { name: /Zoe Bianchi/ }).closest('tr') as HTMLElement
    expect(within(zoe).getAllByRole('cell').map((cell) => cell.textContent)).toEqual(['6', '0'])

    const golColumn = within(table).getByRole('columnheader', { name: /GOL - N\. Telefonate Effettuate/ })
    fireEvent.click(within(golColumn).getByRole('button'))
    expect(golColumn).toHaveAttribute('aria-sort', 'descending')
    expect(operatorNames(table)).toEqual(['Zoe Bianchi', 'Ada Rossi'])
  })

  it('remembers the chosen view across mounts', async () => {
    const { unmount } = renderDashboard()
    fireEvent.click(await screen.findByRole('button', { name: 'By person' }))
    unmount()

    renderDashboard()
    expect(await screen.findByRole('table', { name: 'Statistics by person' })).toBeInTheDocument()
  })

  it('explains an empty by-person view when no category has operator rows', async () => {
    fetchRequestManagementDashboardMock.mockResolvedValue(dashboardData({ categories: [dashboardData().categories[0]] }))
    renderDashboard()
    fireEvent.click(await screen.findByRole('button', { name: 'By person' }))

    expect(await screen.findByText(/No operator to show/)).toBeInTheDocument()
  })

  it('colors each category column with its own conditional formatting rules (spec 0453 AC-008)', async () => {
    fetchFormatRulesMock.mockResolvedValue({
      rules: [
        { column_key: 'phone_calls', operator: 'eq', value: 0, value_to: null, color: 'gray', category_keys: ['consulenza'] },
        { column_key: 'phone_calls', operator: 'gt', value: 5, value_to: null, color: 'red', category_keys: [] },
      ],
      columns: [],
      categories: [],
      colors: [RED, GRAY],
      max_rules: 200,
    })
    renderDashboard()
    fireEvent.click(await screen.findByRole('button', { name: 'By person' }))

    const table = await screen.findByRole('table', { name: 'Statistics by person' })
    const cellsOf = (name: RegExp) =>
      within(within(table).getByRole('rowheader', { name }).closest('tr') as HTMLElement).getAllByRole('cell')
    const pill = (cell: HTMLElement) => within(cell).getByText(/^\d+$/)

    await waitFor(() => expect(pill(cellsOf(/Zoe Bianchi/)[0])).toHaveStyle({ backgroundColor: RED.fill }))
    expect(pill(cellsOf(/Zoe Bianchi/)[1])).toHaveStyle({ backgroundColor: GRAY.fill })
    expect(pill(cellsOf(/Ada Rossi/)[0])).not.toHaveStyle({ color: RED.text })
    expect(pill(cellsOf(/Ada Rossi/)[1])).not.toHaveStyle({ color: GRAY.text })
  })
})
