import { beforeAll, beforeEach, describe, expect, it, vi } from 'vitest'
import { fireEvent, render, screen, waitFor } from '@testing-library/react'
import { QueryClient, QueryClientProvider } from '@tanstack/react-query'
import { MemoryRouter } from 'react-router-dom'
import i18n from '@/i18n'
import { ExportFeedbackProvider } from '@/features/exports/export-feedback-provider'
import { useStartExport } from '@/features/exports/use-start-export'
import type { ExportRun } from '@/features/exports/types'

const downloadMock = vi.fn()
const fetchRunMock = vi.fn()
const toastSuccessMock = vi.fn()
const navigateMock = vi.fn()

vi.mock('@/features/exports/api', () => ({
  downloadExportRun: (...args: unknown[]) => downloadMock(...args),
  fetchExportRun: (...args: unknown[]) => fetchRunMock(...args),
}))
vi.mock('sonner', () => ({
  toast: Object.assign(vi.fn(), { error: vi.fn(), success: (...args: unknown[]) => toastSuccessMock(...args) }),
}))
vi.mock('react-router-dom', async (importOriginal) => ({
  ...(await importOriginal<typeof import('react-router-dom')>()),
  useNavigate: () => navigateMock,
}))

function run(overrides: Partial<ExportRun> = {}): ExportRun {
  return {
    id: 5,
    resource: 'work-orders',
    label: 'Export Work orders',
    status: 'completed',
    mode: 'sync',
    format: 'csv',
    original_filename: 'work-orders-2026-12-17.csv',
    row_count: 291,
    has_file: true,
    error_message: null,
    created_at: '2026-12-17T00:00:00Z',
    completed_at: '2026-12-17T00:00:01Z',
    downloaded_at: null,
    expires_at: null,
    ...overrides,
  }
}

function StartButton({ begin }: { begin: () => Promise<ExportRun> }) {
  const { start } = useStartExport()
  return (
    <button type="button" onClick={() => start(begin)}>
      start
    </button>
  )
}

function renderStart(begin: () => Promise<ExportRun>) {
  const client = new QueryClient({ defaultOptions: { queries: { retry: false } } })
  render(
    <QueryClientProvider client={client}>
      <ExportFeedbackProvider>
        <MemoryRouter>
          <StartButton begin={begin} />
        </MemoryRouter>
      </ExportFeedbackProvider>
    </QueryClientProvider>,
  )
  fireEvent.click(screen.getByRole('button', { name: 'start' }))
}

beforeAll(async () => {
  await i18n.changeLanguage('en')
})

beforeEach(() => {
  downloadMock.mockReset().mockResolvedValue(undefined)
  fetchRunMock.mockReset().mockResolvedValue(run({ status: 'processing', mode: 'async', has_file: false }))
  toastSuccessMock.mockReset()
  navigateMock.mockReset()
})

describe('export sheet', () => {
  it('is the same "Export data" sheet as the table export', async () => {
    renderStart(() => new Promise<ExportRun>(() => undefined))

    expect(await screen.findByRole('dialog', { name: 'Export data' })).toBeInTheDocument()
  })

  it('says the file is being prepared as soon as the export starts', async () => {
    renderStart(() => new Promise<ExportRun>(() => undefined))

    expect(await screen.findByRole('status')).toHaveTextContent('Preparing the file…')
    expect(screen.queryByText(/you can close this window/)).not.toBeInTheDocument()
  })

  it('tells a small export was downloaded, with its file name', async () => {
    renderStart(async () => run())

    expect(await screen.findByRole('status')).toHaveTextContent('Export ready')
    expect(screen.getByText(/work-orders-2026-12-17\.csv/)).toBeInTheDocument()
    expect(downloadMock).toHaveBeenCalledTimes(1)
  })

  it('tells a large export continues in the background and opens My exports', async () => {
    renderStart(async () => run({ status: 'processing', mode: 'async', has_file: false }))

    const status = await screen.findByRole('status')
    await waitFor(() => expect(status).toHaveTextContent('you can close this window'))
    expect(status).toHaveTextContent('Preparing the file…')
    fireEvent.click(screen.getByRole('button', { name: 'Open My exports' }))

    expect(navigateMock).toHaveBeenCalledWith('/exports')
    await waitFor(() => expect(screen.queryByRole('dialog')).not.toBeInTheDocument())
    expect(downloadMock).not.toHaveBeenCalled()
  })

  it('downloads a background run for whoever keeps the sheet open, once it is ready', async () => {
    fetchRunMock.mockResolvedValue(run({ mode: 'async' }))
    renderStart(async () => run({ status: 'processing', mode: 'async', has_file: false }))

    await waitFor(() => expect(screen.getByRole('status')).toHaveTextContent('Export ready'))
    expect(fetchRunMock).toHaveBeenCalledWith(5)
    expect(downloadMock).toHaveBeenCalledWith(expect.objectContaining({ id: 5 }))
  })

  it('shows why a failed export failed', async () => {
    renderStart(async () => run({ status: 'failed', has_file: false, error_message: 'The file could not be generated.' }))

    expect(await screen.findByRole('status')).toHaveTextContent('Export failed')
    expect(screen.getByText('The file could not be generated.')).toBeInTheDocument()
  })

  it('falls back to a toast when the modal was closed while the file was prepared', async () => {
    let resolve: (value: ExportRun) => void = () => undefined
    renderStart(() => new Promise<ExportRun>((done) => (resolve = done)))

    expect(await screen.findByRole('status')).toHaveTextContent('Preparing the file…')
    fireEvent.click(screen.getAllByRole('button', { name: 'Close' })[0])
    resolve(run())

    await waitFor(() =>
      expect(toastSuccessMock).toHaveBeenCalledWith('Export ready: the download of “work-orders-2026-12-17.csv” has started.'),
    )
    expect(screen.queryByRole('dialog')).not.toBeInTheDocument()
  })
})
