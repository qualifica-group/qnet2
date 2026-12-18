import { beforeAll, beforeEach, describe, expect, it, vi } from 'vitest'
import { forwardRef, useImperativeHandle, type ReactNode } from 'react'
import { fireEvent, render, screen, waitFor } from '@testing-library/react'
import { QueryClient, QueryClientProvider } from '@tanstack/react-query'
import { MemoryRouter } from 'react-router-dom'
import i18n from '@/i18n'
import { ExportRunsTable } from '@/features/exports/runs/export-runs-table'
import { exportKeys } from '@/features/exports/query-keys'
import type { RowActionHandler } from '@/features/table/row-actions'
import type { TableActionDefinition } from '@/features/table/types'

const apiMocks = vi.hoisted(() => ({
  downloadExportRun: vi.fn(),
  deleteExportRun: vi.fn(),
  deleteDownloadedExportRuns: vi.fn(),
}))
vi.mock('@/features/exports/api', () => apiMocks)

const toastMocks = vi.hoisted(() => ({ success: vi.fn(), error: vi.fn() }))
vi.mock('sonner', () => ({ toast: toastMocks }))

const confirmMock = vi.hoisted(() => vi.fn())
vi.mock('@/components/confirm-dialog-context', () => ({ useConfirm: () => confirmMock }))

vi.mock('@/features/exports/runs/use-export-runs-auto-refresh', () => ({
  useExportRunsAutoRefresh: vi.fn(),
}))
vi.mock('@/components/page-header', () => ({
  PageHeader: ({ actions }: { actions?: ReactNode }) => <div>{actions}</div>,
}))

const refreshMock = vi.fn()
let capturedOnAction: RowActionHandler | undefined
vi.mock('@/features/table/table-view', () => ({
  TableView: forwardRef<{ refresh: () => void }, { domain: string; onAction?: RowActionHandler }>(
    function TableViewStub({ domain, onAction }, ref) {
      useImperativeHandle(ref, () => ({ refresh: refreshMock }))
      capturedOnAction = onAction
      return <div role="region" aria-label={`table-${domain}`} />
    },
  ),
}))

const DOWNLOAD: TableActionDefinition = { key: 'download', label: 'exportRuns.actions.download', icon: 'download', type: 'link', confirm: false }
// Spec 0465 (REQUIREMENT CHANGED, user request 2026-12-17): the standard table delete, like every other table.
const DELETE: TableActionDefinition = { key: 'delete', label: 'actions.delete', icon: 'trash', type: 'danger', confirm: true }

function renderTable() {
  const client = new QueryClient({ defaultOptions: { queries: { retry: false }, mutations: { retry: false } } })
  const invalidate = vi.spyOn(client, 'invalidateQueries')
  render(
    <QueryClientProvider client={client}>
      <MemoryRouter>
        <ExportRunsTable />
      </MemoryRouter>
    </QueryClientProvider>,
  )
  return { invalidate }
}

beforeAll(async () => {
  await i18n.changeLanguage('en')
})

beforeEach(() => {
  vi.clearAllMocks()
  apiMocks.downloadExportRun.mockResolvedValue(undefined)
  apiMocks.deleteExportRun.mockResolvedValue(undefined)
  apiMocks.deleteDownloadedExportRuns.mockResolvedValue(3)
  confirmMock.mockResolvedValue(true)
})

describe('ExportRunsTable', () => {
  it('mounts the export-runs table under the page header, with no intro text like the other table pages', () => {
    renderTable()

    expect(screen.getByRole('region', { name: 'table-export-runs' })).toBeInTheDocument()
    expect(screen.queryByText(/kept for 7 days/)).not.toBeInTheDocument()
  })

  it('download streams the file of the row, refreshes the grid and invalidates the summary', async () => {
    const { invalidate } = renderTable()

    capturedOnAction?.(DOWNLOAD, { id: 7, original_filename: 'companies.xlsx', actions: ['download'] })

    await waitFor(() =>
      expect(apiMocks.downloadExportRun).toHaveBeenCalledWith({ id: 7, original_filename: 'companies.xlsx' }),
    )
    await waitFor(() => expect(refreshMock).toHaveBeenCalled())
    expect(invalidate).toHaveBeenCalledWith({ queryKey: exportKeys.runsSummary })
  })

  it('a failed download shows an error toast and does not refresh', async () => {
    apiMocks.downloadExportRun.mockRejectedValue(new Error('boom'))
    renderTable()

    capturedOnAction?.(DOWNLOAD, { id: 7, actions: ['download'] })

    await waitFor(() => expect(toastMocks.error).toHaveBeenCalledWith('Could not download the file. Try again.'))
    expect(refreshMock).not.toHaveBeenCalled()
  })

  it('delete deletes the run, toasts and refreshes (the table asks the confirmation)', async () => {
    renderTable()

    capturedOnAction?.(DELETE, { id: 7, actions: ['delete'] })

    await waitFor(() => expect(apiMocks.deleteExportRun).toHaveBeenCalledWith(7))
    await waitFor(() => expect(toastMocks.success).toHaveBeenCalledWith('Export deleted.'))
    expect(refreshMock).toHaveBeenCalled()
  })

  it('"Delete already downloaded" confirms, then toasts how many were deleted', async () => {
    renderTable()

    fireEvent.click(screen.getByRole('button', { name: 'Delete already downloaded' }))

    await waitFor(() => expect(apiMocks.deleteDownloadedExportRuns).toHaveBeenCalledTimes(1))
    expect(confirmMock).toHaveBeenCalledWith(expect.objectContaining({ tone: 'destructive' }))
    await waitFor(() => expect(toastMocks.success).toHaveBeenCalledWith('3 exports deleted.'))
    expect(refreshMock).toHaveBeenCalled()
  })

  it('"Delete already downloaded" does nothing when the confirmation is declined', async () => {
    confirmMock.mockResolvedValue(false)
    renderTable()

    fireEvent.click(screen.getByRole('button', { name: 'Delete already downloaded' }))

    await waitFor(() => expect(confirmMock).toHaveBeenCalled())
    expect(apiMocks.deleteDownloadedExportRuns).not.toHaveBeenCalled()
  })
})
