import { beforeAll, beforeEach, describe, expect, it, vi } from 'vitest'
import type { ReactNode } from 'react'
import { fireEvent, render, screen, waitFor } from '@testing-library/react'
import { MemoryRouter } from 'react-router-dom'
import { QueryClient, QueryClientProvider } from '@tanstack/react-query'
import { toast } from 'sonner'
import i18n from '@/i18n'
import { ConfirmDialogProvider } from '@/components/confirm-dialog'
import { downloadPurchaseRequestPdf } from '@/features/purchase-requests/api'
import { makeRequest } from '@/features/purchase-requests/purchase-request-fixtures'
import { PurchaseRequestFormActions } from '@/features/purchase-requests/purchase-request-form-actions'
import { PurchaseRequestsTable } from '@/features/purchase-requests/purchase-requests-table'
import type { RowActionHandler } from '@/features/table/row-actions'
import type { TableActionDefinition, TableRow } from '@/features/table/types'

/**
 * Spec 0441 AC-006/AC-007: the "Download PDF" row action of the RDA list and the
 * "Print PDF" button of the RDA record both download GET /purchase-requests/{id}/pdf.
 * The generic `<TableView>` is stubbed to fire the row action.
 */

vi.mock('@/features/purchase-requests/api', async (importOriginal) => ({
  ...(await importOriginal<typeof import('@/features/purchase-requests/api')>()),
  downloadPurchaseRequestPdf: vi.fn(),
}))

vi.mock('sonner', () => ({ toast: { success: vi.fn(), error: vi.fn() } }))

vi.mock('@/features/modules/use-module-open-mode', () => ({ useModuleOpenMode: () => 'modal' }))

vi.mock('@/features/auth/use-abilities', () => ({
  useAbilities: () => ({ can: () => true, hasRole: () => false, roles: [], isLoading: false }),
}))

vi.mock('@/components/page-header', () => ({
  PageHeader: ({ actions }: { actions?: ReactNode }) => <div>{actions}</div>,
}))

const ROW: TableRow = { id: 42, actions: ['view', 'pdf'] }
const PDF_ACTION: TableActionDefinition = { key: 'pdf', label: 'purchaseRequests.actions.pdf', icon: 'file-down', type: 'action', confirm: false }
let capturedIconMap: Record<string, unknown> = {}

vi.mock('@/features/table/table-view', () => ({
  TableView: function TableViewStub({ onAction, iconMap }: { onAction: RowActionHandler; iconMap?: Record<string, unknown> }) {
    capturedIconMap = iconMap ?? {}
    return (
      <button type="button" onClick={() => onAction(PDF_ACTION, ROW)}>
        trigger-pdf
      </button>
    )
  },
}))

const downloadMock = vi.mocked(downloadPurchaseRequestPdf)

function withProviders(node: ReactNode) {
  const client = new QueryClient({ defaultOptions: { queries: { retry: false } } })
  return render(
    <QueryClientProvider client={client}>
      <ConfirmDialogProvider>
        <MemoryRouter>{node}</MemoryRouter>
      </ConfirmDialogProvider>
    </QueryClientProvider>,
  )
}

beforeAll(async () => {
  await i18n.changeLanguage('en')
})

beforeEach(() => {
  downloadMock.mockReset()
  vi.mocked(toast.success).mockReset()
  vi.mocked(toast.error).mockReset()
  capturedIconMap = {}
})

describe('RDA list - "Download PDF" row action (AC-006)', () => {
  it('downloads the PDF of the row and maps the file-down icon', async () => {
    downloadMock.mockResolvedValue()
    withProviders(<PurchaseRequestsTable />)

    fireEvent.click(screen.getByRole('button', { name: 'trigger-pdf' }))

    await waitFor(() => expect(toast.success).toHaveBeenCalledWith('PDF generated.'))
    expect(downloadMock).toHaveBeenCalledWith(42)
    expect(capturedIconMap).toHaveProperty('file-down')
  })

  it('shows an error toast when the download fails', async () => {
    downloadMock.mockRejectedValue(new Error('boom'))
    withProviders(<PurchaseRequestsTable />)

    fireEvent.click(screen.getByRole('button', { name: 'trigger-pdf' }))

    await waitFor(() => expect(toast.error).toHaveBeenCalledWith('Unable to generate the PDF. Please try again.'))
  })
})

describe('RDA record - "Print PDF" button (AC-007)', () => {
  it('downloads the PDF and stays disabled while the download runs', async () => {
    let finish: () => void = () => undefined
    downloadMock.mockImplementation(() => new Promise<void>((resolve) => { finish = resolve }))
    withProviders(<PurchaseRequestFormActions request={makeRequest({ id: 7 })} onClosed={vi.fn()} onDeleted={vi.fn()} />)
    const button = screen.getByRole('button', { name: 'Print PDF' })

    fireEvent.click(button)

    expect(downloadMock).toHaveBeenCalledWith(7)
    await waitFor(() => expect(button).toBeDisabled())
    finish()
    await waitFor(() => expect(button).toBeEnabled())
  })
})
