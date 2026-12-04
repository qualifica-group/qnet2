import { beforeAll, beforeEach, describe, expect, it, vi } from 'vitest'
import { fireEvent, render, screen, waitFor, within } from '@testing-library/react'
import { QueryClient, QueryClientProvider } from '@tanstack/react-query'
import i18n from '@/i18n'
import { ConfirmDialogProvider } from '@/components/confirm-dialog'
import { REQUEST_MODULE } from '@/features/request-management/request-module'
import type { ReportFilterView, ReportFilterViewFilters } from '@/features/request-management/report-filter-views-api'
import { DashboardSavedFilters } from '@/features/request-management/request-dashboard-saved-filters'

// Spec 0454 AC-006: the statistics' "Saved filters" menu.

const fetchReportFilterViews = vi.fn()
const createReportFilterView = vi.fn()
const deleteReportFilterView = vi.fn()
let canPublish = true

vi.mock('@/features/request-management/report-filter-views-api', () => ({
  fetchReportFilterViews: (...args: unknown[]) => fetchReportFilterViews(...args),
  createReportFilterView: (...args: unknown[]) => createReportFilterView(...args),
  deleteReportFilterView: (...args: unknown[]) => deleteReportFilterView(...args),
}))
vi.mock('@/features/auth/use-abilities', () => ({
  useAbilities: () => ({ can: () => canPublish, isLoading: false }),
}))
vi.mock('sonner', () => ({ toast: { success: vi.fn(), error: vi.fn() } }))
// Spec 0455: the people picker's for-select source.
vi.mock('@/features/for-select/api', async (importOriginal) => ({
  ...(await importOriginal<typeof import('@/features/for-select/api')>()),
  fetchForSelect: vi.fn().mockResolvedValue({
    items: [{ id: 7, label: 'Mario Rossi' }],
    export_link: null,
    pagination: { total: 1, offset: 0, limit: 25, total_pages: 1, has_more: false },
  }),
}))

const CURRENT: ReportFilterViewFilters = { category_keys: ['gol'], row_mode: 'all', operator_keys: ['11'], site_keys: null }

const MINE: ReportFilterView = {
  id: 1,
  name: 'Mario',
  filters: { category_keys: ['gol'], row_mode: 'all', operator_keys: ['11'], site_keys: null },
  visibility: 'private',
  owned: true,
  owner_name: null,
  recipients: [],
}
const SHARED: ReportFilterView = {
  id: 2,
  name: 'Team APL',
  filters: { category_keys: ['apl'], row_mode: 'operators_only', operator_keys: null, site_keys: ['3'] },
  visibility: 'shared',
  owned: false,
  owner_name: 'Jane Doe',
  recipients: [],
}

function renderMenu(views: ReportFilterView[], canSave = true) {
  fetchReportFilterViews.mockResolvedValue(views)
  const onApply = vi.fn()
  const client = new QueryClient({ defaultOptions: { queries: { retry: false } } })
  render(
    <QueryClientProvider client={client}>
      <ConfirmDialogProvider>
        <DashboardSavedFilters current={CURRENT} canSave={canSave} onApply={onApply} />
      </ConfirmDialogProvider>
    </QueryClientProvider>,
  )
  return { onApply }
}

/** Radix' DropdownMenu trigger opens on `pointerdown`, not `click`. */
async function openMenu() {
  fireEvent.pointerDown(await screen.findByRole('button', { name: /Saved filters/ }), { button: 0, ctrlKey: false })
}

beforeAll(async () => {
  await i18n.changeLanguage('en')
})

beforeEach(() => {
  fetchReportFilterViews.mockReset()
  createReportFilterView.mockReset()
  deleteReportFilterView.mockReset()
  canPublish = true
})

describe('DashboardSavedFilters', () => {
  it('lists my filters and the shared ones, marks the active one and applies on click', async () => {
    const { onApply } = renderMenu([MINE, SHARED])

    await openMenu()

    const mine = await screen.findByRole('menuitem', { name: /Mario/ })
    expect(within(mine).getByLabelText('Active')).toBeInTheDocument()
    expect(screen.getByText('My views')).toBeInTheDocument()
    expect(screen.getByText(/Shared by Jane Doe/)).toBeInTheDocument()
    expect(within(screen.getByRole('menuitem', { name: /Team APL/ })).queryByLabelText('Active')).toBeNull()

    fireEvent.click(screen.getByRole('menuitem', { name: /Team APL/ }))
    expect(onApply).toHaveBeenCalledWith(SHARED.filters)
  })

  it('offers delete only on my own filters, after confirmation', async () => {
    deleteReportFilterView.mockResolvedValue(undefined)
    renderMenu([MINE, SHARED])

    await openMenu()
    const deletes = await screen.findAllByRole('menuitem', { name: 'Delete view' })
    expect(deletes).toHaveLength(1)

    fireEvent.click(deletes[0])
    fireEvent.click(within(await screen.findByRole('alertdialog')).getByRole('button', { name: 'Confirm' }))

    await waitFor(() => expect(deleteReportFilterView).toHaveBeenCalledWith(REQUEST_MODULE.apiBasePath, 1))
  })

  it('saves the applied selection with a name and the chosen visibility', async () => {
    createReportFilterView.mockResolvedValue({ ...MINE, name: 'Weekly' })
    renderMenu([])

    await openMenu()
    expect(await screen.findByText('No saved views yet.')).toBeInTheDocument()
    const save = screen.getByRole('button', { name: 'Save view' })
    expect(save).toBeDisabled()

    fireEvent.change(screen.getByRole('textbox', { name: 'View name' }), { target: { value: ' Weekly ' } })
    fireEvent.click(screen.getByRole('button', { name: 'Everyone' }))
    fireEvent.click(save)

    await waitFor(() =>
      expect(createReportFilterView).toHaveBeenCalledWith(REQUEST_MODULE.apiBasePath, {
        name: 'Weekly',
        visibility: 'shared',
        filters: CURRENT,
      }),
    )
  })

  it('shares with chosen people, sending recipient_ids (spec 0455 AC-006)', async () => {
    createReportFilterView.mockResolvedValue({ ...MINE, name: 'Per Mario', visibility: 'users' })
    renderMenu([])

    await openMenu()
    fireEvent.change(await screen.findByRole('textbox', { name: 'View name' }), { target: { value: 'Per Mario' } })
    fireEvent.click(screen.getByRole('button', { name: 'People' }))
    expect(screen.getByRole('button', { name: 'Save view' })).toBeDisabled()

    fireEvent.click(screen.getByRole('button', { name: 'Recipients' }))
    fireEvent.click(await screen.findByRole('option', { name: /Mario Rossi/ }))
    fireEvent.click(screen.getByRole('button', { name: 'Save view' }))

    await waitFor(() =>
      expect(createReportFilterView).toHaveBeenCalledWith(REQUEST_MODULE.apiBasePath, {
        name: 'Per Mario',
        visibility: 'users',
        recipient_ids: [7],
        filters: CURRENT,
      }),
    )
  })

  it('hides the sharing options without the publish permission', async () => {
    canPublish = false
    renderMenu([])

    await openMenu()

    expect(await screen.findByRole('button', { name: 'Save view' })).toBeInTheDocument()
    expect(screen.queryByRole('button', { name: 'Everyone' })).toBeNull()
    expect(screen.queryByRole('button', { name: 'People' })).toBeNull()
  })

  it('keeps saving disabled while the applied filters are not ready', async () => {
    renderMenu([], false)

    await openMenu()
    fireEvent.change(await screen.findByRole('textbox', { name: 'View name' }), { target: { value: 'Weekly' } })

    expect(screen.getByRole('button', { name: 'Save view' })).toBeDisabled()
  })
})
