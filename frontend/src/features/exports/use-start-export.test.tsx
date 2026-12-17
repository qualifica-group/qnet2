import { beforeAll, beforeEach, describe, expect, it, vi } from 'vitest'
import type { ReactNode } from 'react'
import { AxiosError } from 'axios'
import { act, renderHook, waitFor } from '@testing-library/react'
import { QueryClient, QueryClientProvider } from '@tanstack/react-query'
import { MemoryRouter } from 'react-router-dom'
import i18n from '@/i18n'
import { useStartExport } from '@/features/exports/use-start-export'
import type { ExportRun } from '@/features/exports/types'

const downloadMock = vi.fn()
const toastMock = vi.fn()
const toastErrorMock = vi.fn()
const toastSuccessMock = vi.fn()
const navigateMock = vi.fn()

vi.mock('@/features/exports/api', () => ({
  downloadExportRun: (...args: unknown[]) => downloadMock(...args),
}))
vi.mock('sonner', () => ({
  toast: Object.assign((...args: unknown[]) => toastMock(...args), {
    error: (...args: unknown[]) => toastErrorMock(...args),
    success: (...args: unknown[]) => toastSuccessMock(...args),
  }),
}))
vi.mock('react-router-dom', async (importOriginal) => ({
  ...(await importOriginal<typeof import('react-router-dom')>()),
  useNavigate: () => navigateMock,
}))

function run(overrides: Partial<ExportRun> = {}): ExportRun {
  return {
    id: 5,
    resource: 'companies',
    label: 'Export Companies',
    status: 'completed',
    mode: 'sync',
    format: 'csv',
    original_filename: 'companies-2026-07-03.csv',
    row_count: 3,
    has_file: true,
    error_message: null,
    created_at: '2026-07-03T00:00:00Z',
    completed_at: '2026-07-03T00:00:01Z',
    downloaded_at: null,
    expires_at: null,
    ...overrides,
  }
}

function renderStart() {
  const client = new QueryClient({ defaultOptions: { queries: { retry: false } } })
  const wrapper = ({ children }: { children: ReactNode }) => (
    <QueryClientProvider client={client}>
      <MemoryRouter>{children}</MemoryRouter>
    </QueryClientProvider>
  )
  return renderHook(() => useStartExport(), { wrapper })
}

function axiosError(status: number, data: Record<string, unknown>) {
  return new AxiosError('x', String(status), undefined, undefined, { status, data } as never)
}

beforeAll(async () => {
  await i18n.changeLanguage('en')
})

beforeEach(() => {
  downloadMock.mockReset().mockResolvedValue(undefined)
  toastMock.mockReset()
  toastErrorMock.mockReset()
  toastSuccessMock.mockReset()
  navigateMock.mockReset()
})

describe('useStartExport', () => {
  it('downloads a completed run at once, with its own file name', async () => {
    const { result } = renderStart()

    act(() => result.current.start(async () => run()))

    await waitFor(() => expect(downloadMock).toHaveBeenCalledWith(expect.objectContaining({ id: 5, original_filename: 'companies-2026-07-03.csv' })))
    expect(toastMock).not.toHaveBeenCalled()
  })

  it('tells the user a processing run continues in the background, with a link to I miei export', async () => {
    const { result } = renderStart()

    act(() => result.current.start(async () => run({ status: 'processing', mode: 'async', has_file: false })))

    await waitFor(() => expect(toastMock).toHaveBeenCalledTimes(1))
    const [message, options] = toastMock.mock.calls[0] as [string, { action: { label: string; onClick: () => void } }]
    expect(message).toBe(i18n.t('exports.startedInBackground'))
    expect(options.action.label).toBe(i18n.t('exports.openMyExports'))
    options.action.onClick()
    expect(navigateMock).toHaveBeenCalledWith('/exports')
    expect(downloadMock).not.toHaveBeenCalled()
  })

  it('shows the message of a failed run', async () => {
    const { result } = renderStart()

    act(() => result.current.start(async () => run({ status: 'failed', has_file: false, error_message: 'Disk full' })))

    await waitFor(() => expect(toastErrorMock).toHaveBeenCalledWith('Disk full'))
    expect(downloadMock).not.toHaveBeenCalled()
  })

  it('names the missing permission and module on a 403', async () => {
    const { result } = renderStart()

    act(() =>
      result.current.start(async () => {
        throw axiosError(403, {
          success: false,
          message: 'Forbidden',
          authorization: { reason: 'missing_permission', permission: 'companies.export' },
        })
      }),
    )

    await waitFor(() =>
      expect(toastErrorMock).toHaveBeenCalledWith('You do not have the «Export» permission on the «Companies» module.'),
    )
  })

  it("shows the server's own message on a 422, and the generic one when there is none", async () => {
    const { result } = renderStart()

    act(() => result.current.start(async () => { throw axiosError(422, { success: false, message: 'No statement.' }) }))
    await waitFor(() => expect(toastErrorMock).toHaveBeenCalledWith('No statement.'))

    act(() => result.current.start(async () => { throw axiosError(500, {}) }))
    await waitFor(() => expect(toastErrorMock).toHaveBeenCalledWith(i18n.t('exports.errors.generic')))
  })
})
