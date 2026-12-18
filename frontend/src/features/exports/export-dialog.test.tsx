import { beforeAll, beforeEach, describe, expect, it, vi } from 'vitest'
import type { ReactNode } from 'react'
import { fireEvent, render, screen, waitFor } from '@testing-library/react'
import { QueryClient, QueryClientProvider } from '@tanstack/react-query'
import { MemoryRouter } from 'react-router-dom'
import type { ColumnState, GridApi } from 'ag-grid-community'
import i18n from '@/i18n'
import { ExportDialog } from '@/features/exports/export-dialog'
import type { ExportRun } from '@/features/exports/types'
import type { FilterRules, TableColumn, TableRow } from '@/features/table/types'

/**
 * Spec 0014 AC-010: the generic export dialog, driven entirely through the
 * frozen `/exports/{domain}` contract. The API module is mocked (same
 * convention as `import-dialog.test.tsx`); every assertion queries by
 * accessible role/text, never `data-testid`.
 */

const createExportMock = vi.fn()

vi.mock('@/features/exports/api', () => ({
  createExport: (...args: unknown[]) => createExportMock(...args),
}))

// The start flow (download, toasts) has its own test: here `start` just runs the create call.
vi.mock('@/features/exports/use-start-export', () => ({
  useStartExport: () => ({ start: (begin: () => Promise<unknown>) => void begin(), isStarting: false }),
}))

const COLUMNS: TableColumn[] = [
  {
    id: 'name',
    label: 'companies.columns.denomination',
    type: 'text',
    visible: true,
    width: null,
    order: 0,
    sortable: true,
    filterable: true,
  },
]

beforeAll(async () => {
  await i18n.changeLanguage('en')
})

beforeEach(() => {
  createExportMock.mockReset()
})

function wrapper() {
  const client = new QueryClient({ defaultOptions: { queries: { retry: false } } })
  return ({ children }: { children: ReactNode }) => (
    <QueryClientProvider client={client}>
      <MemoryRouter>{children}</MemoryRouter>
    </QueryClientProvider>
  )
}

function stubGridApi(
  columnState: ColumnState[],
  filterModel: Record<string, unknown> = {},
): GridApi<TableRow> {
  return {
    getColumnState: () => columnState,
    getFilterModel: () => filterModel,
    getGridOption: () => undefined,
  } as unknown as GridApi<TableRow>
}

function baseRun(overrides: Partial<ExportRun> = {}): ExportRun {
  return {
    id: 1,
    resource: 'companies',
    label: 'Export Companies',
    status: 'processing',
    mode: 'async',
    format: 'csv',
    original_filename: 'companies-2026-07-03.csv',
    row_count: null,
    has_file: false,
    error_message: null,
    created_at: '2026-07-03T00:00:00Z',
    completed_at: null,
    downloaded_at: null,
    expires_at: null,
    ...overrides,
  }
}

function renderDialog(
  gridApi: GridApi<TableRow> | null = stubGridApi([{ colId: 'name', hide: false } as ColumnState]),
  onOpenChange = vi.fn(),
  opportunityId?: number | null,
  advancedFilters?: Record<string, string>,
  customFilterRules?: FilterRules | null,
) {
  render(
    <ExportDialog
      domain="companies"
      open
      onOpenChange={onOpenChange}
      gridApi={gridApi}
      columns={COLUMNS}
      search=""
      advancedFilters={advancedFilters}
      customFilterRules={customFilterRules}
      opportunityId={opportunityId}
    />,
    { wrapper: wrapper() },
  )
}

describe('ExportDialog', () => {
  it('starts the export with the chosen format, name and current grid state, then closes (AC-010)', async () => {
    createExportMock.mockResolvedValue(baseRun())
    const onOpenChange = vi.fn()

    renderDialog(undefined, onOpenChange)

    fireEvent.click(screen.getByRole('radio', { name: /excel/i }))
    fireEvent.click(screen.getByRole('button', { name: /^export$/i }))

    await waitFor(() =>
      expect(createExportMock).toHaveBeenCalledWith('companies', {
        format: 'xlsx',
        label: 'Export Companies',
        columns: [{ colId: 'name', header: 'Denomination' }],
        sortModel: undefined,
        filterModel: undefined,
        search: undefined,
      }),
    )
    expect(onOpenChange).toHaveBeenCalledWith(false)
  })

  it('reads the grid state when it opens, not when the grid became ready', async () => {
    createExportMock.mockResolvedValue(baseRun({ status: 'processing' }))
    let columnState: ColumnState[] = [{ colId: 'name', hide: true } as ColumnState]
    const gridApi = {
      getColumnState: () => columnState,
      getFilterModel: () => ({}),
      getGridOption: () => undefined,
    } as unknown as GridApi<TableRow>
    const props = { domain: 'companies', onOpenChange: vi.fn(), gridApi, columns: COLUMNS, search: '' }
    const { rerender } = render(<ExportDialog {...props} open={false} />, { wrapper: wrapper() })

    columnState = [{ colId: 'name', hide: false, sort: 'asc', sortIndex: 0 } as ColumnState]
    rerender(<ExportDialog {...props} open />)
    fireEvent.click(screen.getByRole('button', { name: /^export$/i }))

    await waitFor(() =>
      expect(createExportMock).toHaveBeenCalledWith('companies', expect.objectContaining({
        columns: [{ colId: 'name', header: 'Denomination' }],
        sortModel: [{ colId: 'name', sort: 'asc' }],
      })),
    )
  })

  it('disables the export button while the grid api is not ready yet', () => {
    renderDialog(null)

    expect(screen.getByRole('button', { name: /^export$/i })).toBeDisabled()
  })

  // Spec 0067 D-5/AC-070: the Opportunity detail's Quotes panel scopes the
  // export payload with the row-set scope it was mounted with.
  it('includes opportunityId in the create payload when given (spec 0067)', async () => {
    createExportMock.mockResolvedValue(baseRun({ status: 'processing' }))

    renderDialog(
      stubGridApi([{ colId: 'name', hide: false } as ColumnState]),
      vi.fn(),
      7,
    )
    fireEvent.click(screen.getByRole('button', { name: /^export$/i }))

    await waitFor(() =>
      expect(createExportMock).toHaveBeenCalledWith(
        'companies',
        expect.objectContaining({ opportunityId: 7 }),
      ),
    )
  })

  // A single-category tab scopes the export like the rows request, or its
  // `attr.*` filters are refused by the server.
  it('includes the category tab productCategoryId in the create payload when given', async () => {
    createExportMock.mockResolvedValue(baseRun({ status: 'processing' }))

    render(
      <ExportDialog
        domain="request-management"
        open
        onOpenChange={vi.fn()}
        gridApi={stubGridApi([{ colId: 'name', hide: false } as ColumnState])}
        columns={COLUMNS}
        search=""
        productCategoryId={12}
      />,
      { wrapper: wrapper() },
    )
    fireEvent.click(screen.getByRole('button', { name: /^export$/i }))

    await waitFor(() =>
      expect(createExportMock).toHaveBeenCalledWith(
        'request-management',
        expect.objectContaining({ productCategoryId: 12 }),
      ),
    )
  })

  // The file must hold the rows the grid shows: the applied advanced filters
  // travel with the payload and count in the summary.
  it('includes the applied advanced filters in the create payload and the summary', async () => {
    createExportMock.mockResolvedValue(baseRun({ status: 'processing' }))

    renderDialog(
      stubGridApi([{ colId: 'name', hide: false } as ColumnState], { name: { type: 'contains' } }),
      vi.fn(),
      null,
      { status: 'completed' },
    )

    expect(screen.getByText('Active filters').nextElementSibling).toHaveTextContent('2')

    fireEvent.click(screen.getByRole('button', { name: /^export$/i }))

    await waitFor(() =>
      expect(createExportMock).toHaveBeenCalledWith(
        'companies',
        expect.objectContaining({ advancedFilters: { status: 'completed' } }),
      ),
    )
  })

  // Spec 0158 AC-003: the export matches the grid exactly when a custom
  // filter is active, so the payload carries the rules too.
  it('includes customFilterRules in the create payload when a custom filter is active', async () => {
    createExportMock.mockResolvedValue(baseRun({ status: 'processing' }))
    const rules = { and: [{ field: 'status', operator: 'equals', value: 'open' }], or: [] }

    renderDialog(undefined, vi.fn(), null, undefined, rules)

    fireEvent.click(screen.getByRole('button', { name: /^export$/i }))

    await waitFor(() =>
      expect(createExportMock).toHaveBeenCalledWith(
        'companies',
        expect.objectContaining({ customFilterRules: rules }),
      ),
    )
  })

  it('omits customFilterRules entirely when there is no active custom filter', async () => {
    createExportMock.mockResolvedValue(baseRun({ status: 'processing' }))

    renderDialog()

    fireEvent.click(screen.getByRole('button', { name: /^export$/i }))

    await waitFor(() =>
      expect(createExportMock.mock.calls[0][1]).not.toHaveProperty('customFilterRules'),
    )
  })
})
