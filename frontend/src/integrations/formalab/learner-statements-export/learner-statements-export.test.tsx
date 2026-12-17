import { beforeAll, beforeEach, describe, expect, it, vi } from 'vitest'
import type { ReactNode } from 'react'
import { fireEvent, render, screen, waitFor } from '@testing-library/react'
import { QueryClient, QueryClientProvider } from '@tanstack/react-query'
import i18n from '@/i18n'
import { DropdownMenu, DropdownMenuContent, DropdownMenuTrigger } from '@/components/ui/dropdown-menu'
import type { TableExportMenuContext } from '@/features/table/table-view-props'
import type { TableSelection } from '@/features/table/use-bulk-actions-slot'
import { LearnerStatementsExportItem } from '@/integrations/formalab/learner-statements-export/learner-statements-export-item'
import type { ExternalExport } from '@/features/exports/use-export'
import { formalabExportSource } from '@/integrations/formalab/export-run/api'

/**
 * Spec 0460 AC-007: "Prospetto contabilità discenti" shows only with ticked commesse of which at
 * least one has a prospetto, and downloads the whole selection.
 */

const eligibleMock = vi.fn()
const startMock = vi.fn()
const startExportMock = vi.fn()
const STARTED_RUN = { id: 41, resource: 'formalab-x', status: 'processing', format: 'xlsx', original_filename: 'f.xlsx', row_count: null, has_file: false, created_at: '' }
const canMock = vi.fn()

vi.mock('@/integrations/formalab/learner-statements-export/api', async (importOriginal) => ({
  ...(await importOriginal<typeof import('@/integrations/formalab/learner-statements-export/api')>()),
  fetchEligibleWorkOrderIds: (...args: unknown[]) => eligibleMock(...args),
  startLearnerStatements: (...args: unknown[]) => startMock(...args),
}))
vi.mock('@/features/auth/use-abilities', () => ({
  useAbilities: () => ({ can: (permission: string) => canMock(permission), hasRole: () => false, roles: [], isLoading: false }),
}))

const ACTION = 'Prospetto contabilità discenti'

const CHECKING = 'Prospetto contabilità discenti: verifica delle commesse…'

const SCOPE = { productCategoryBranchId: null, workOrderType: null }

function contextWith(selection: TableSelection): TableExportMenuContext {
  return {
    gridApi: null,
    columns: [],
    search: '',
    advancedFilters: {},
    customFilterRules: null,
    selection,
    openGenericExport: vi.fn(),
    startExport: (...args: unknown[]) => startExportMock(...args),
    genericExportItem: null,
  }
}

function renderItem(ids: number[], loading = false) {
  const client = new QueryClient({ defaultOptions: { queries: { retry: false }, mutations: { retry: false } } })
  const wrapper = ({ children }: { children: ReactNode }) => <QueryClientProvider client={client}>{children}</QueryClientProvider>
  render(
    <DropdownMenu open>
      <DropdownMenuTrigger>options</DropdownMenuTrigger>
      <DropdownMenuContent>
        <LearnerStatementsExportItem context={contextWith({ ids, rows: [], ...(loading ? { loading } : {}) })} scope={SCOPE} />
      </DropdownMenuContent>
    </DropdownMenu>,
    { wrapper },
  )
}

beforeAll(async () => {
  await i18n.changeLanguage('it')
})

beforeEach(() => {
  eligibleMock.mockReset()
  startMock.mockReset().mockResolvedValue(STARTED_RUN)
  startExportMock.mockReset()
  canMock.mockImplementation((permission: string) => permission === 'work-orders.viewCosts')
})

describe('Prospetto contabilità discenti in the Commesse export menu (spec 0460)', () => {
  it('starts the whole selection in the export sheet when at least one commessa has a prospetto', async () => {
    eligibleMock.mockResolvedValue([3])
    renderItem([7, 3])

    fireEvent.click(await screen.findByRole('menuitem', { name: ACTION }))

    await waitFor(() => expect(startExportMock).toHaveBeenCalledTimes(1))
    const [report] = startExportMock.mock.calls[0] as [ExternalExport]
    expect(report.source).toBe(formalabExportSource)
    await expect(report.start()).resolves.toBe(STARTED_RUN)
    expect(startMock).toHaveBeenCalledWith([3, 7])
    expect(eligibleMock).toHaveBeenCalledWith([3, 7])
  })

  it('hides the entry when no selected commessa has a prospetto', async () => {
    eligibleMock.mockResolvedValue([])
    renderItem([5])

    await waitFor(() => expect(eligibleMock).toHaveBeenCalledTimes(1))
    expect(screen.queryByRole('menuitem', { name: ACTION })).not.toBeInTheDocument()
  })

  it('hides the entry without a selection or without the costs permission, asking nothing', () => {
    renderItem([])
    canMock.mockReturnValue(false)
    renderItem([5])

    expect(screen.queryByRole('menuitem', { name: ACTION })).not.toBeInTheDocument()
    expect(eligibleMock).not.toHaveBeenCalled()
  })

  it('shows the entry disabled while the server checks the selection', async () => {
    eligibleMock.mockReturnValue(new Promise(() => undefined))
    renderItem([1, 2, 3])

    const item = await screen.findByRole('menuitem', { name: CHECKING })
    expect(item).toHaveAttribute('aria-disabled', 'true')
  })

  it('shows the entry disabled while a "select all" loads its rows, asking nothing yet', async () => {
    renderItem([], true)

    expect(await screen.findByRole('menuitem', { name: CHECKING })).toHaveAttribute('aria-disabled', 'true')
    expect(eligibleMock).not.toHaveBeenCalled()
  })
})
