import type { ReactNode } from 'react'
import { beforeAll, beforeEach, describe, expect, it, vi } from 'vitest'
import { fireEvent, render, screen, waitFor, within } from '@testing-library/react'
import { QueryClient, QueryClientProvider } from '@tanstack/react-query'
import { AxiosError } from 'axios'
import { MemoryRouter } from 'react-router-dom'
import i18n from '@/i18n'
import { presetRange } from '@/features/request-management/dashboard-period-presets'
import { RequestDashboardFilterBar } from '@/features/request-management/request-dashboard-filter-bar'
import {
  requestReportDefaultValues,
  toRequestReportFilterPayload,
} from '@/features/request-management/request-report-schema'
import type {
  RequestReportCategory,
  RequestReportOperator,
  RequestReportSite,
} from '@/features/request-management/report-api'
import type { ExportRun } from '@/features/exports/types'
import type { RequestReportLayout } from '@/features/request-management/report-layout'

/**
 * Spec 0106 AC-040/AC-041, AC-045..AC-046: the report action, which the user
 * directive of 2026-09-08 moved out of the table's options menu and next to
 * the dashboard's "Filters" button. It runs on the APPLIED filters — no form
 * of its own — through the frozen `/request-management/report` contract; the
 * page hosting it is gated by `request-statistics.view` (spec 0185). The
 * format (csv or xlsx) is picked from the action's own menu, like the table
 * export offers. The API
 * module is mocked; every assertion queries by accessible role/label, never
 * `data-testid`.
 */

const createRequestManagementReportMock = vi.fn()
const downloadExportRunMock = vi.fn()
const toastMock = vi.fn()
const toastErrorMock = vi.fn()

vi.mock('@/features/request-management/report-api', () => ({
  createRequestManagementReport: (...args: unknown[]) => createRequestManagementReportMock(...args),
  fetchRequestManagementReportCategories: vi.fn(),
}))
vi.mock('@/features/exports/api', () => ({
  downloadExportRun: (...args: unknown[]) => downloadExportRunMock(...args),
}))
vi.mock('sonner', () => ({
  toast: Object.assign((...args: unknown[]) => toastMock(...args), {
    error: (...args: unknown[]) => toastErrorMock(...args),
  }),
}))

// The saved-filters menu has its own test (spec 0454); here it is out of the way.
vi.mock('@/features/request-management/request-dashboard-saved-filters', () => ({
  DashboardSavedFilters: () => null,
}))

const CATEGORIES: RequestReportCategory[] = [
  { key: 'gol', label: 'GOL', depth: 0, parent_key: null, path_label: 'GOL' },
  { key: 'consulenza', label: 'Consulenza', depth: 0, parent_key: null, path_label: 'Consulenza' },
]
const SITES: RequestReportSite[] = [
  { key: '3', label: 'Via Roma 1 - Frattamaggiore' },
  { key: '7', label: 'Corso Italia 9 - Napoli' },
]
const OPERATORS: RequestReportOperator[] = [
  { key: '11', label: 'Ada Rossi', site_keys: ['3'] },
  { key: '12', label: 'Zoe Bianchi', site_keys: ['7'] },
]

const APPLIED_FILTERS = {
  ...requestReportDefaultValues(['gol', 'consulenza']),
  date_from: '2026-09-01',
  date_to: '2026-09-30',
}

/**
 * What the panel actually hands the bar (spec 0109 D-9): the NORMALIZED
 * payload, with `operator_keys` already dropped because every operator is
 * selected. The file must be generated from this, not from the raw form
 * values — otherwise the CSV and the charts would read the selection
 * differently.
 */
const APPLIED_PAYLOAD = toRequestReportFilterPayload(APPLIED_FILTERS, [], [])

beforeAll(async () => {
  await i18n.changeLanguage('en')
})

beforeEach(() => {
  createRequestManagementReportMock.mockReset()
  downloadExportRunMock.mockReset().mockResolvedValue(undefined)
  toastMock.mockReset()
  toastErrorMock.mockReset()
})

function run(overrides: Partial<ExportRun> = {}): ExportRun {
  return {
    id: 1,
    resource: 'request-management-report',
    label: 'Report',
    status: 'processing',
    mode: 'async',
    format: 'csv',
    original_filename: 'request-management-report-2026-09-01_2026-09-30.csv',
    row_count: null,
    has_file: false,
    error_message: null,
    created_at: '2026-09-01T00:00:00Z',
    completed_at: null,
    downloaded_at: null,
    expires_at: null,
    ...overrides,
  }
}

function wrapper() {
  const client = new QueryClient({ defaultOptions: { queries: { retry: false } } })
  return ({ children }: { children: ReactNode }) => (
    <QueryClientProvider client={client}>
      <MemoryRouter>{children}</MemoryRouter>
    </QueryClientProvider>
  )
}

/** Radix' DropdownMenu trigger opens on `pointerdown`, not `click`. */
function openReportMenu() {
  fireEvent.pointerDown(screen.getByRole('button', { name: /Generate report/ }), {
    button: 0,
    ctrlKey: false,
  })
}

function generate(format: 'CSV' | 'Excel (XLSX)') {
  openReportMenu()
  fireEvent.click(screen.getByRole('menuitem', { name: format }))
}

function renderBar(filtersReady = true, filters = APPLIED_FILTERS, view: RequestReportLayout = 'category') {
  const onEdit = vi.fn()
  const onApplyPeriod = vi.fn()
  const onViewChange = vi.fn()
  render(
    <RequestDashboardFilterBar
      filters={filters}
      payload={APPLIED_PAYLOAD}
      categories={CATEGORIES}
      sites={SITES}
      operators={OPERATORS}
      filtersReady={filtersReady}
      onEdit={onEdit}
      onApplyPeriod={onApplyPeriod}
      view={view}
      onViewChange={onViewChange}
      onApplySavedFilter={vi.fn()}
    />,
    { wrapper: wrapper() },
  )
  return { onEdit, onApplyPeriod, onViewChange }
}

describe('RequestDashboardFilterBar', () => {
  it('shows the applied filters as chips and opens the sheet on demand (user directive 2026-09-18)', () => {
    const { onEdit } = renderBar(true, {
      ...APPLIED_FILTERS,
      site_keys: SITES.map((site) => site.key),
      operator_keys: OPERATORS.map((operator) => operator.key),
    })

    const chips = within(screen.getByRole('list', { name: 'Applied filters' })).getAllByRole('listitem')
    expect(chips.map((chip) => chip.textContent)).toEqual([
      'Period01/09/2026 – 30/09/2026',
      'CategoriesAll categories',
      'SitesAll sites',
      'OperatorsAll operators',
      'RowsEverything',
    ])

    fireEvent.click(screen.getByRole('button', { name: 'Filters' }))
    expect(onEdit).toHaveBeenCalledTimes(1)
  })

  it.each([
    ['only From', { date_from: '2026-09-01', date_to: '' }, 'Periodfrom 01/09/2026'],
    ['only To', { date_from: '', date_to: '2026-09-30' }, 'Periodup to 30/09/2026'],
    ['neither', { date_from: '', date_to: '' }, 'PeriodAll time'],
  ])('labels an open period bound in the Period chip: %s (spec 0169 D-5)', (_case, dates, expected) => {
    renderBar(true, { ...APPLIED_FILTERS, ...dates })

    const [period] = within(screen.getByRole('list', { name: 'Applied filters' })).getAllByRole('listitem')
    expect(period.textContent).toBe(expected)
  })

  it('applies a one-click period, dates only (spec 0192 D-2, AC-001)', () => {
    const { onApplyPeriod } = renderBar()

    fireEvent.click(screen.getByRole('button', { name: 'Yesterday' }))

    expect(onApplyPeriod).toHaveBeenCalledWith(presetRange('yesterday'))
  })

  it('presses the preset the applied dates match (spec 0192 AC-001)', () => {
    renderBar(true, { ...APPLIED_FILTERS, ...presetRange('last7Days') })

    const periods = within(screen.getByRole('group', { name: 'Period' }))
    expect(periods.getByRole('button', { name: 'Last 7 days' })).toHaveAttribute('aria-pressed', 'true')
    expect(periods.getByRole('button', { name: 'Custom' })).toHaveAttribute('aria-pressed', 'false')
  })

  it('presses Custom for dates matching no preset, and opens the sheet from it (spec 0192 AC-001)', () => {
    const { onEdit } = renderBar(true, { ...APPLIED_FILTERS, date_from: '2020-01-01', date_to: '2020-01-02' })

    const custom = screen.getByRole('button', { name: 'Custom' })
    expect(custom).toHaveAttribute('aria-pressed', 'true')
    fireEvent.click(custom)
    expect(onEdit).toHaveBeenCalledTimes(1)
  })

  it('names the narrowed dimensions, operators included when they follow the sites', () => {
    renderBar(true, {
      ...APPLIED_FILTERS,
      category_keys: ['consulenza'],
      site_keys: ['7'],
      operator_keys: ['12'],
    })

    const list = within(screen.getByRole('list', { name: 'Applied filters' }))
    expect(list.getByText('Consulenza')).toBeInTheDocument()
    expect(list.getByText('Corso Italia 9 - Napoli')).toBeInTheDocument()
    expect(list.getByText('All of the selected sites')).toBeInTheDocument()
  })

  it('hides the site and operator chips under "total only"', () => {
    renderBar(true, { ...APPLIED_FILTERS, row_mode: 'total_only' })

    const list = within(screen.getByRole('list', { name: 'Applied filters' }))
    expect(list.queryByText('Sites')).not.toBeInTheDocument()
    expect(list.queryByText('Operators')).not.toBeInTheDocument()
  })

  it('shows the view toggle beside the periods and reports the pick (user request 2026-12-04)', () => {
    const { onViewChange } = renderBar()

    const views = screen.getByRole('group', { name: 'Statistics view' })
    expect(within(views).getByRole('button', { name: 'By category' })).toHaveAttribute('aria-pressed', 'true')
    fireEvent.click(within(views).getByRole('button', { name: 'By person' }))
    expect(onViewChange).toHaveBeenCalledWith('person')
  })

  it('generates the by-person file in the by-person view (user request 2026-12-04)', async () => {
    createRequestManagementReportMock.mockResolvedValue(run({ status: 'processing' }))

    renderBar(true, APPLIED_FILTERS, 'person')
    generate('Excel (XLSX)')

    await waitFor(() =>
      expect(createRequestManagementReportMock).toHaveBeenCalledWith('/request-management', {
        date_from: '2026-09-01',
        date_to: '2026-09-30',
        category_keys: ['gol', 'consulenza'],
        row_mode: 'all',
        format: 'xlsx',
        layout: 'person',
      }),
    )
  })

  it('starts the report on the applied filters and downloads a small one at once (AC-045/AC-045-ter)', async () => {
    createRequestManagementReportMock.mockResolvedValue(
      run({ status: 'completed', mode: 'sync', has_file: true }),
    )

    renderBar()
    generate('CSV')

    await waitFor(() =>
      expect(createRequestManagementReportMock).toHaveBeenCalledWith('/request-management', {
        date_from: '2026-09-01',
        date_to: '2026-09-30',
        category_keys: ['gol', 'consulenza'],
        row_mode: 'all',
        format: 'csv',
      }),
    )
    await waitFor(() =>
      expect(downloadExportRunMock).toHaveBeenCalledWith(
        expect.objectContaining({ id: 1, original_filename: 'request-management-report-2026-09-01_2026-09-30.csv' }),
      ),
    )
  })

  it('announces a queued report instead of polling for it (spec 0465 D-7)', async () => {
    createRequestManagementReportMock.mockResolvedValue(run({ status: 'processing' }))

    renderBar()
    generate('CSV')

    await waitFor(() => expect(toastMock).toHaveBeenCalledTimes(1))
    expect(downloadExportRunMock).not.toHaveBeenCalled()
  })

  it('shows the message of a failed run, without downloading', async () => {
    createRequestManagementReportMock.mockResolvedValue(
      run({ status: 'failed', error_message: 'Report generation failed.' }),
    )

    renderBar()
    generate('CSV')

    await waitFor(() => expect(toastErrorMock).toHaveBeenCalledWith('Report generation failed.'))
    expect(downloadExportRunMock).not.toHaveBeenCalled()
  })

  it('surfaces a localized error on a 403 create response (AC-046)', async () => {
    createRequestManagementReportMock.mockRejectedValue(
      new AxiosError('Forbidden', '403', undefined, undefined, {
        status: 403,
        data: {
          success: false,
          message: 'Forbidden',
          authorization: { reason: 'missing_permission', permission: 'request-management.export' },
        },
      } as never),
    )

    renderBar()
    generate('CSV')

    await waitFor(() =>
      expect(toastErrorMock).toHaveBeenCalledWith(
        'You do not have the «Export» permission on the «Request Management» module.',
      ),
    )
  })

  it('surfaces the server message on a 422 create response (AC-046)', async () => {
    createRequestManagementReportMock.mockRejectedValue(
      new AxiosError('Unprocessable', '422', undefined, undefined, {
        status: 422,
        data: { success: false, message: 'The dates entered are invalid.' },
      } as never),
    )

    renderBar()
    generate('CSV')

    await waitFor(() => expect(toastErrorMock).toHaveBeenCalledWith('The dates entered are invalid.'))
  })

  it('asks the backend for xlsx when Excel is picked (user directive 2026-09-08)', async () => {
    createRequestManagementReportMock.mockResolvedValue(run({ status: 'processing' }))

    renderBar()
    generate('Excel (XLSX)')

    await waitFor(() =>
      expect(createRequestManagementReportMock).toHaveBeenCalledWith(
        '/request-management',
        expect.objectContaining({ format: 'xlsx' }),
      ),
    )
  })

  it('cannot generate before the filters are usable (AC-049)', () => {
    renderBar(false)

    expect(screen.getByRole('button', { name: /Generate report/ })).toBeDisabled()
    expect(createRequestManagementReportMock).not.toHaveBeenCalled()
  })
})
