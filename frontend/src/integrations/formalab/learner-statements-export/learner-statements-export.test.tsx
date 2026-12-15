import { beforeAll, beforeEach, describe, expect, it, vi } from 'vitest'
import type { ReactNode } from 'react'
import { fireEvent, render, screen, waitFor } from '@testing-library/react'
import { QueryClient, QueryClientProvider } from '@tanstack/react-query'
import { AxiosError, type AxiosResponse } from 'axios'
import i18n from '@/i18n'
import { DropdownMenu, DropdownMenuContent, DropdownMenuTrigger } from '@/components/ui/dropdown-menu'
import type { TableExportMenuContext } from '@/features/table/table-view-props'
import type { TableSelection } from '@/features/table/use-bulk-actions-slot'
import { LearnerStatementsExportItem } from '@/integrations/formalab/learner-statements-export/learner-statements-export-item'

/**
 * Spec 0460 AC-007: "Prospetto contabilità discenti" shows only with ticked commesse of which at
 * least one has a prospetto, and downloads the whole selection; a refused selection keeps the
 * entry disabled with the server's reason.
 */

const eligibleMock = vi.fn()
const downloadMock = vi.fn()
const canMock = vi.fn()

vi.mock('@/integrations/formalab/learner-statements-export/api', async (importOriginal) => ({
  ...(await importOriginal<typeof import('@/integrations/formalab/learner-statements-export/api')>()),
  fetchEligibleWorkOrderIds: (...args: unknown[]) => eligibleMock(...args),
  downloadLearnerStatements: (...args: unknown[]) => downloadMock(...args),
}))
vi.mock('@/features/auth/use-abilities', () => ({
  useAbilities: () => ({ can: (permission: string) => canMock(permission), hasRole: () => false, roles: [], isLoading: false }),
}))
vi.mock('sonner', () => ({ toast: { error: vi.fn() } }))

const ACTION = 'Prospetto contabilità discenti'

const SCOPE = { productCategoryBranchId: null, workOrderType: null }

const TOO_MANY = 'Troppe commesse selezionate per il prospetto contabilita\' discenti (massimo 100).'

function contextWith(selection: TableSelection): TableExportMenuContext {
  return {
    gridApi: null,
    columns: [],
    search: '',
    advancedFilters: {},
    customFilterRules: null,
    selection,
    openGenericExport: vi.fn(),
    genericExportItem: null,
  }
}

function renderItem(ids: number[]) {
  const client = new QueryClient({ defaultOptions: { queries: { retry: false }, mutations: { retry: false } } })
  const wrapper = ({ children }: { children: ReactNode }) => <QueryClientProvider client={client}>{children}</QueryClientProvider>
  render(
    <DropdownMenu open>
      <DropdownMenuTrigger>options</DropdownMenuTrigger>
      <DropdownMenuContent>
        <LearnerStatementsExportItem context={contextWith({ ids, rows: [] })} scope={SCOPE} />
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
  downloadMock.mockReset().mockResolvedValue(undefined)
  canMock.mockImplementation((permission: string) => permission === 'work-orders.viewCosts')
})

describe('Prospetto contabilità discenti in the Commesse export menu (spec 0460)', () => {
  it('downloads the whole selection when at least one commessa has a prospetto', async () => {
    eligibleMock.mockResolvedValue([3])
    renderItem([7, 3])

    fireEvent.click(await screen.findByRole('menuitem', { name: ACTION }))

    await waitFor(() => expect(downloadMock).toHaveBeenCalledWith([3, 7]))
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

  it('keeps the entry disabled with the reason when the server refuses the selection', async () => {
    eligibleMock.mockRejectedValue(
      new AxiosError('Unprocessable', 'ERR_BAD_REQUEST', undefined, undefined, { status: 422, data: { success: false, message: TOO_MANY } } as AxiosResponse),
    )
    renderItem([1, 2])

    const item = await screen.findByRole('menuitem', { name: ACTION })
    expect(item).toHaveAttribute('aria-disabled', 'true')
    expect(item.parentElement).toHaveAttribute('title', TOO_MANY)
  })
})
