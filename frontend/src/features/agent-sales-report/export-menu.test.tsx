import { beforeAll, beforeEach, describe, expect, it, vi } from 'vitest'
import type { ReactNode } from 'react'
import { fireEvent, render, screen, waitFor } from '@testing-library/react'
import { QueryClient, QueryClientProvider } from '@tanstack/react-query'
import type { ColumnState, GridApi } from 'ag-grid-community'
import i18n from '@/i18n'
import { DropdownMenu, DropdownMenuContent, DropdownMenuTrigger } from '@/components/ui/dropdown-menu'
import { AgentSalesReportExportMenu } from '@/features/agent-sales-report/export-menu'
import type { TableExportMenuContext } from '@/features/table/table-view-props'
import type { TableRow } from '@/features/table/types'

/**
 * Spec 0365 AC-015: the three-entry export menu. Sommario opens the generic
 * dialog; Dettagli and Righe dettaglio post the live grid state to their
 * endpoint (the start call is mocked; failures are `useStartExport`'s).
 */

const downloadMock = vi.fn()
vi.mock('@/features/exports/use-start-export', () => ({
  useStartExport: () => ({ start: (begin: () => Promise<unknown>) => void begin(), isStarting: false }),
}))
vi.mock('@/features/agent-sales-report/api', async (importOriginal) => ({
  ...(await importOriginal<typeof import('@/features/agent-sales-report/api')>()),
  startAgentSalesReportExport: (...args: unknown[]) => downloadMock(...args),
}))

beforeAll(async () => {
  await i18n.changeLanguage('en')
})

beforeEach(() => {
  downloadMock.mockReset()
})

function stubGridApi(): GridApi<TableRow> {
  const columnState: ColumnState[] = [
    { colId: 'code', hide: false, sort: 'asc', sortIndex: 0 },
    { colId: 'title', hide: false },
  ]
  return {
    getColumnState: () => columnState,
    getFilterModel: () => ({ registry: { filterType: 'set', values: ['Acme'] } }),
    getGridOption: () => undefined,
  } as unknown as GridApi<TableRow>
}

function renderMenu(openGenericExport = vi.fn()) {
  const context: TableExportMenuContext = {
    gridApi: stubGridApi(),
    columns: [
      { id: 'code', label: 'agentSalesReport.columns.code', type: 'text', visible: true, width: null, order: 0, sortable: true, filterable: true },
      { id: 'title', label: 'agentSalesReport.columns.title', type: 'text', visible: true, width: null, order: 1, sortable: true, filterable: true },
    ],
    search: ' rossi ',
    advancedFilters: {},
    customFilterRules: null,
    selection: { ids: [], rows: [] },
    openGenericExport,
    genericExportItem: null,
  }
  const client = new QueryClient({ defaultOptions: { mutations: { retry: false } } })
  const wrapper = ({ children }: { children: ReactNode }) => (
    <QueryClientProvider client={client}>{children}</QueryClientProvider>
  )
  render(
    <DropdownMenu open>
      <DropdownMenuTrigger>options</DropdownMenuTrigger>
      <DropdownMenuContent>
        <AgentSalesReportExportMenu context={context} />
      </DropdownMenuContent>
    </DropdownMenu>,
    { wrapper },
  )
  return { openGenericExport }
}

describe('AgentSalesReportExportMenu (spec 0365)', () => {
  it('lists the three export entries and the summary opens the generic export', () => {
    const { openGenericExport } = renderMenu()

    expect(screen.getByRole('menuitem', { name: 'Summary' })).toBeInTheDocument()
    expect(screen.getByRole('menuitem', { name: 'Details' })).toBeInTheDocument()
    expect(screen.getByRole('menuitem', { name: 'Detail lines' })).toBeInTheDocument()

    fireEvent.click(screen.getByRole('menuitem', { name: 'Summary' }))
    expect(openGenericExport).toHaveBeenCalledTimes(1)
    expect(downloadMock).not.toHaveBeenCalled()
  })

  it.each([
    ['Details', 'details'],
    ['Detail lines', 'lines'],
  ])('%s starts its export with the live grid state', async (label, kind) => {
    downloadMock.mockResolvedValue({ status: 'completed' })
    renderMenu()

    fireEvent.click(screen.getByRole('menuitem', { name: label }))

    await waitFor(() => expect(downloadMock).toHaveBeenCalledTimes(1))
    expect(downloadMock).toHaveBeenCalledWith(kind, {
      sortModel: [{ colId: 'code', sort: 'asc' }],
      filterModel: { registry: { filterType: 'set', values: ['Acme'] } },
      search: 'rossi',
      advancedFilters: {},
      customFilterRules: null,
    })
  })
})
