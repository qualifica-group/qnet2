import { beforeAll, beforeEach, describe, expect, it, vi } from 'vitest'
import type { ReactNode } from 'react'
import { fireEvent, render, renderHook, screen, waitFor } from '@testing-library/react'
import { QueryClient, QueryClientProvider } from '@tanstack/react-query'
import type { ColumnState, GridApi } from 'ag-grid-community'
import i18n from '@/i18n'
import { DropdownMenu, DropdownMenuContent, DropdownMenuItem, DropdownMenuTrigger } from '@/components/ui/dropdown-menu'
import type { TableExportMenuContext } from '@/features/table/table-view-props'
import type { TableRow } from '@/features/table/types'
import { useIntegrationWorkOrderExportMenu } from '@/integrations/use-integration-work-order-export-menu'
import type { WorkOrderExportScope } from '@/integrations/types'

/**
 * Spec 0456 AC-008: the Commesse export menu keeps the generic entry and adds
 * Formalab's "Riepilogo corsi formazione" while the integration is active and
 * the user may export and see costs; the entry posts grid state and page scope.
 */

const downloadMock = vi.fn()
const canMock = vi.fn()
const activeMock = vi.fn()

vi.mock('@/integrations/formalab/course-summary/api', () => ({
  downloadCourseSummary: (...args: unknown[]) => downloadMock(...args),
}))
vi.mock('@/features/auth/use-abilities', () => ({
  useAbilities: () => ({ can: (permission: string) => canMock(permission), hasRole: () => false, roles: [], isLoading: false }),
}))
vi.mock('@/integrations/use-active-integrations', () => ({
  useActiveIntegrations: () => ({ active: activeMock(), isLoading: false }),
}))
vi.mock('sonner', () => ({ toast: { error: vi.fn() } }))

const SCOPE: WorkOrderExportScope = { productCategoryBranchId: 1, workOrderType: 'processing' }

function grantOnly(permissions: string[]) {
  canMock.mockImplementation((permission: string) => permissions.includes(permission))
}

function stubGridApi(): GridApi<TableRow> {
  const columnState: ColumnState[] = [{ colId: 'code', hide: false, sort: 'desc', sortIndex: 0 }]
  return {
    getColumnState: () => columnState,
    getFilterModel: () => ({ code: { filterType: 'text', type: 'contains', filter: 'COM-1' } }),
    getGridOption: () => undefined,
  } as unknown as GridApi<TableRow>
}

const CONTEXT: TableExportMenuContext = {
  gridApi: stubGridApi(),
  columns: [{ id: 'code', label: 'workOrders.columns.code', type: 'text', visible: true, width: null, order: 0, sortable: true, filterable: true }],
  search: '',
  advancedFilters: { parent_category: [1] },
  customFilterRules: null,
  openGenericExport: vi.fn(),
  genericExportItem: <DropdownMenuItem>generic-export</DropdownMenuItem>,
}

function useMenu(enabled = true) {
  return useIntegrationWorkOrderExportMenu(SCOPE, enabled)
}

function renderMenu() {
  const { result } = renderHook(() => useMenu())
  const client = new QueryClient({ defaultOptions: { mutations: { retry: false } } })
  const wrapper = ({ children }: { children: ReactNode }) => (
    <QueryClientProvider client={client}>{children}</QueryClientProvider>
  )
  render(
    <DropdownMenu open>
      <DropdownMenuTrigger>options</DropdownMenuTrigger>
      <DropdownMenuContent>{result.current?.(CONTEXT)}</DropdownMenuContent>
    </DropdownMenu>,
    { wrapper },
  )
}

beforeAll(async () => {
  await i18n.changeLanguage('it')
})

beforeEach(() => {
  downloadMock.mockReset()
  activeMock.mockReturnValue(['formalab'])
  grantOnly(['work-orders.export', 'work-orders.viewCosts'])
})

describe('Commesse export menu with Formalab (spec 0456)', () => {
  it('keeps the generic entry and downloads the summary with grid state and page scope', async () => {
    downloadMock.mockResolvedValue(undefined)
    renderMenu()

    expect(screen.getByRole('menuitem', { name: 'generic-export' })).toBeInTheDocument()
    fireEvent.click(screen.getByRole('menuitem', { name: 'Riepilogo corsi formazione' }))

    await waitFor(() => expect(downloadMock).toHaveBeenCalledTimes(1))
    expect(downloadMock).toHaveBeenCalledWith({
      sortModel: [{ colId: 'code', sort: 'desc' }],
      filterModel: { code: { filterType: 'text', type: 'contains', filter: 'COM-1' } },
      search: null,
      advancedFilters: { parent_category: [1] },
      customFilterRules: null,
      productCategoryBranchId: 1,
      work_order_type: 'processing',
    })
  })

  it('hides the summary without the costs permission, keeping the generic entry', () => {
    grantOnly(['work-orders.export'])
    renderMenu()

    expect(screen.getByRole('menuitem', { name: 'generic-export' })).toBeInTheDocument()
    expect(screen.queryByRole('menuitem', { name: 'Riepilogo corsi formazione' })).not.toBeInTheDocument()
  })

  it.each([
    ['Formalab is not active', () => activeMock.mockReturnValue([]), true],
    ['the user cannot export', () => grantOnly(['work-orders.viewCosts']), true],
    ['the grid is not the Commesse one', () => undefined, false],
  ])('leaves the plain generic export when %s', (_label, arrange, enabled) => {
    arrange()
    const { result } = renderHook(() => useMenu(enabled))

    expect(result.current).toBeUndefined()
  })
})
