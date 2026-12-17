import { beforeAll, beforeEach, describe, expect, it, vi } from 'vitest'
import type { ReactNode } from 'react'
import { AxiosError } from 'axios'
import { fireEvent, render, screen, waitFor } from '@testing-library/react'
import { QueryClient, QueryClientProvider } from '@tanstack/react-query'
import type { ColumnState, GridApi } from 'ag-grid-community'
import i18n from '@/i18n'
import { ExportDialog, type ExportDialogProps } from '@/features/exports/export-dialog'
import { useExport, type ExternalExport } from '@/features/exports/use-export'
import { useTableExport } from '@/features/exports/use-table-export'
import type { ExportRun } from '@/features/exports/types'
import type { FilterRules, TableColumn, TableRow } from '@/features/table/types'

/**
 * Spec 0014 AC-010: the generic export dialog, driven entirely through the
 * frozen `/exports/{domain}` contract. The API module is mocked (same
 * convention as `import-dialog.test.tsx`); every assertion queries by
 * accessible role/text, never `data-testid`.
 */

const createExportMock = vi.fn()
const getExportRunMock = vi.fn()
const downloadExportMock = vi.fn()

vi.mock('@/features/exports/api', () => ({
  createExport: (...args: unknown[]) => createExportMock(...args),
  getExportRun: (...args: unknown[]) => getExportRunMock(...args),
  downloadExport: (...args: unknown[]) => downloadExportMock(...args),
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
  downloadExportMock.mockResolvedValue(undefined)
})

function wrapper() {
  const client = new QueryClient({ defaultOptions: { queries: { retry: false } } })
  return ({ children }: { children: ReactNode }) => (
    <QueryClientProvider client={client}>{children}</QueryClientProvider>
  )
}

/** The dialog with the flow its table owns (`useExport`), as `TableView` mounts it. */
function ExportDialogHarness({ domain, ...props }: Omit<ExportDialogProps, 'exportState'> & { domain: string }) {
  const exportState = useExport({ domain })
  return <ExportDialog exportState={exportState} {...props} />
}

/** A report of the export menu (e.g. a Formalab workbook), started into the same sheet. */
function ExternalReportHarness({ report }: { report: ExternalExport }) {
  const { exportState, open, setOpen, startExport } = useTableExport('work-orders')
  return (
    <>
      <button type="button" onClick={() => startExport(report)}>
        start report
      </button>
      <ExportDialog exportState={exportState} open={open} onOpenChange={setOpen} gridApi={null} columns={COLUMNS} search="" />
    </>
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
    status: 'processing',
    format: 'csv',
    original_filename: 'companies-2026-07-03.csv',
    row_count: null,
    has_file: false,
    created_at: '2026-07-03T00:00:00Z',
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
    <ExportDialogHarness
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
  it('creates the export with the chosen format and current grid state, then polls to completed (AC-010)', async () => {
    createExportMock.mockResolvedValue(baseRun({ status: 'processing' }))
    getExportRunMock.mockResolvedValue(
      baseRun({ status: 'completed', row_count: 42, has_file: true }),
    )

    renderDialog()

    fireEvent.click(screen.getByRole('radio', { name: /excel/i }))
    fireEvent.click(screen.getByRole('button', { name: /^export$/i }))

    await waitFor(() =>
      expect(createExportMock).toHaveBeenCalledWith('companies', {
        format: 'xlsx',
        columns: [{ colId: 'name', header: 'Denomination' }],
        sortModel: undefined,
        filterModel: undefined,
        search: undefined,
      }),
    )

    expect(await screen.findByText('Completed', {}, { timeout: 3000 })).toBeInTheDocument()
    expect(screen.getByText('42 rows exported')).toBeInTheDocument()
    expect(screen.getByRole('button', { name: /download file/i })).toBeInTheDocument()
  }, 10000)

  it('downloads the generated file once the run is completed', async () => {
    createExportMock.mockResolvedValue(baseRun({ status: 'processing' }))
    getExportRunMock.mockResolvedValue(
      baseRun({ status: 'completed', row_count: 5, has_file: true }),
    )

    renderDialog()
    fireEvent.click(screen.getByRole('button', { name: /^export$/i }))

    await screen.findByRole('button', { name: /download file/i }, { timeout: 3000 })
    fireEvent.click(screen.getByRole('button', { name: /download file/i }))

    await waitFor(() => expect(downloadExportMock).toHaveBeenCalledWith('companies', 1))
  }, 10000)

  it('names the missing permission and module on a 403 create response (AC-002, AC-014)', async () => {
    createExportMock.mockRejectedValue(
      new AxiosError('Forbidden', '403', undefined, undefined, {
        status: 403,
        data: {
          success: false,
          message: 'Forbidden',
          authorization: { reason: 'missing_permission', permission: 'companies.export' },
        },
      } as never),
    )

    renderDialog()
    fireEvent.click(screen.getByRole('button', { name: /^export$/i }))

    expect(await screen.findByRole('alert')).toHaveTextContent(
      'You do not have the «Export» permission on the «Companies» module.',
    )
  })

  it('keeps the generic message on a 500 create response (AC-014)', async () => {
    createExportMock.mockRejectedValue(
      new AxiosError('Server error', '500', undefined, undefined, {
        status: 500,
        data: { success: false, message: 'Boom' },
      } as never),
    )

    renderDialog()
    fireEvent.click(screen.getByRole('button', { name: /^export$/i }))

    expect(await screen.findByRole('alert')).toHaveTextContent(i18n.t('exports.errors.generic'))
  })

  it('surfaces a localized error on a 422 create response (AC-004)', async () => {
    createExportMock.mockRejectedValue(
      new AxiosError('Unprocessable', '422', undefined, undefined, {
        status: 422,
        data: { success: false, message: 'Invalid' },
      } as never),
    )

    renderDialog()
    fireEvent.click(screen.getByRole('button', { name: /^export$/i }))

    expect(await screen.findByRole('alert')).toHaveTextContent(
      'The export request could not be validated. Please try again.',
    )
  })

  it('reads the grid state when it opens, not when the grid became ready', async () => {
    createExportMock.mockResolvedValue(baseRun({ status: 'processing' }))
    getExportRunMock.mockResolvedValue(baseRun({ status: 'processing' }))
    let columnState: ColumnState[] = [{ colId: 'name', hide: true } as ColumnState]
    const gridApi = {
      getColumnState: () => columnState,
      getFilterModel: () => ({}),
      getGridOption: () => undefined,
    } as unknown as GridApi<TableRow>
    const props = { domain: 'companies', onOpenChange: vi.fn(), gridApi, columns: COLUMNS, search: '' }
    const { rerender } = render(<ExportDialogHarness {...props} open={false} />, { wrapper: wrapper() })

    columnState = [{ colId: 'name', hide: false, sort: 'asc', sortIndex: 0 } as ColumnState]
    rerender(<ExportDialogHarness {...props} open />)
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
      <ExportDialogHarness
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

  describe('a report started from the export menu (user request 2026-12-17)', () => {
    function report(start: () => Promise<ExportRun>) {
      const source = {
        key: 'formalab-work-orders',
        getRun: vi.fn(async () => baseRun({ resource: 'formalab-course-summary', status: 'completed', row_count: 3, has_file: true })),
        download: vi.fn(async () => undefined),
      }
      return { source, start: vi.fn(start) }
    }

    it('opens the sheet on its progress and downloads the file from its own source', async () => {
      createExportMock.mockClear()
      const external = report(async () => baseRun({ resource: 'formalab-course-summary' }))
      render(<ExternalReportHarness report={external} />, { wrapper: wrapper() })

      fireEvent.click(screen.getByRole('button', { name: 'start report' }))
      fireEvent.click(await screen.findByRole('button', { name: /download file/i }, { timeout: 3000 }))

      await waitFor(() => expect(external.source.download).toHaveBeenCalledWith(expect.objectContaining({ id: 1, status: 'completed' })))
      expect(external.start).toHaveBeenCalledTimes(1)
      expect(screen.queryByRole('radiogroup')).not.toBeInTheDocument()
      expect(createExportMock).not.toHaveBeenCalled()
    }, 10000)

    it('shows the report\'s own refusal instead of the form', async () => {
      const external = report(async () => {
        throw new AxiosError('Unprocessable', '422', undefined, undefined, {
          status: 422,
          data: { success: false, message: 'Nessuna delle commesse selezionate ha un prospetto.' },
        } as never)
      })
      render(<ExternalReportHarness report={external} />, { wrapper: wrapper() })

      fireEvent.click(screen.getByRole('button', { name: 'start report' }))

      expect(await screen.findByRole('alert')).toHaveTextContent('Nessuna delle commesse selezionate ha un prospetto.')
      expect(screen.queryByRole('button', { name: /^export$/i })).not.toBeInTheDocument()
    })
  })
})
