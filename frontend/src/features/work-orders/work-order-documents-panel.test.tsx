import { beforeEach, describe, expect, it, vi } from 'vitest'
import { fireEvent, render, screen, waitFor, within } from '@testing-library/react'
import { QueryClient, QueryClientProvider } from '@tanstack/react-query'
import type { ReactNode } from 'react'
import '@/i18n'
import { ConfirmDialogProvider } from '@/components/confirm-dialog'
import { buildDocument, buildItem, buildRequest, httpError } from '@/features/document-requests/document-request-fixtures'
import type { DocumentRequestList } from '@/features/document-requests/types'
import type { FilePreview } from '@/features/file-preview/types'
import { WorkOrderDocumentsPanel } from '@/features/work-orders/work-order-documents-panel'

const fetchListMock = vi.fn<(workOrderId: number) => Promise<DocumentRequestList>>()
const previewMock = vi.fn<(id: number, documentId: number | string) => Promise<FilePreview>>()
const canMock = vi.fn<(permission: string) => boolean>()

vi.mock('@/features/document-requests/api', async (importOriginal) => ({
  ...(await importOriginal<typeof import('@/features/document-requests/api')>()),
  fetchDocumentRequests: (id: number) => fetchListMock(id),
  fetchDocumentRequestFilePreview: (id: number, documentId: number | string) => previewMock(id, documentId),
}))
vi.mock('@/features/file-preview/file-preview-pdf-viewer', () => ({
  default: ({ title }: { title: string }) => <section aria-label={title}>pdf-pages</section>,
}))
vi.mock('@/features/auth/use-abilities', () => ({ useAbilities: () => ({ can: (permission: string) => canMock(permission) }) }))
vi.mock('@/features/attachments/documents-section', () => ({
  DocumentsSection: ({ resource, id, canUpload }: { resource: string; id: number; canUpload: boolean }) => (
    <div>
      documents-section {resource} {id} {String(canUpload)}
    </div>
  ),
}))

const REVIEWER = { update: true, remind: true, cancel: true, review: true, complete: true, refresh_rules: true }

function renderPanel() {
  const client = new QueryClient({ defaultOptions: { queries: { retry: false } } })
  const Wrapper = ({ children }: { children: ReactNode }) => (
    <QueryClientProvider client={client}>
      <ConfirmDialogProvider>{children}</ConfirmDialogProvider>
    </QueryClientProvider>
  )
  return render(<WorkOrderDocumentsPanel workOrderId={5} canUpload canDelete={false} />, { wrapper: Wrapper })
}

function nestedRequest() {
  return buildRequest({
    title: 'Pratica bando',
    permissions: REVIEWER,
    sections: [
      { name: 'Societari', description: null, parent_index: null, depth: 1 },
      { name: 'Soci', description: null, parent_index: 0, depth: 2 },
    ],
    items: [
      buildItem({
        id: 1,
        section_index: 0,
        name: 'Visura camerale',
        status_reason: 'Documento valido',
        documents: [
          buildDocument({ id: 11, is_current: false, original_name: 'visura_vecchia.pdf' }),
          buildDocument({ id: 12, original_name: 'visura_2026.pdf' }),
        ],
      }),
      buildItem({ id: 2, section_index: 1, name: 'Documento soci', status: 'pending', documents: [] }),
      buildItem({ id: 3, section_index: null, name: 'Delega', documents: [buildDocument({ id: 13, original_name: 'delega.pdf' })] }),
    ],
  })
}

describe('WorkOrderDocumentsPanel', () => {
  beforeEach(() => {
    vi.clearAllMocks()
    canMock.mockReturnValue(true)
  })

  it('nests request, groups and subgroups with their items, then the uploads under "Altri documenti" (AC-001, AC-007)', async () => {
    fetchListMock.mockResolvedValue({ requests: [nestedRequest()], canCreate: true })
    renderPanel()

    const request = await screen.findByRole('article', { name: 'Pratica bando' })
    const group = within(request).getByRole('region', { name: 'Societari' })
    const subgroup = within(group).getByRole('region', { name: 'Soci' })
    expect(within(group).getByText('Visura camerale')).toBeInTheDocument()
    expect(within(subgroup).getByText('Documento soci')).toBeInTheDocument()
    expect(screen.getByRole('heading', { name: 'Documenti da checklist' })).toBeInTheDocument()
    expect(screen.getByRole('heading', { name: 'Altri documenti' })).toBeInTheDocument()
    expect(screen.getByText('documents-section work_order 5 true')).toBeInTheDocument()
  })

  it('shows only the current file next to an item, with icon preview and download and no status or reason (AC-002)', async () => {
    fetchListMock.mockResolvedValue({ requests: [nestedRequest()], canCreate: true })
    renderPanel()

    const group = await screen.findByRole('region', { name: 'Societari' })
    expect(within(group).getByText(/visura_2026\.pdf/)).toBeInTheDocument()
    expect(within(group).queryByText(/visura_vecchia\.pdf/)).not.toBeInTheDocument()
    expect(within(group).getByRole('button', { name: 'Anteprima di visura_2026.pdf' })).toBeInTheDocument()
    expect(within(group).getByRole('button', { name: 'Scarica visura_2026.pdf' })).toBeInTheDocument()
    // Status, reason and request state live in the requests tab: the tree shows none of them.
    expect(within(group).queryByText('Approvato')).not.toBeInTheDocument()
    expect(within(group).queryByText(/Motivo/)).not.toBeInTheDocument()
    expect(screen.queryByText('In corso')).not.toBeInTheDocument()
  })

  it('shows "Non ricevuto" on an item without files and no file buttons (AC-003)', async () => {
    fetchListMock.mockResolvedValue({ requests: [nestedRequest()], canCreate: true })
    renderPanel()

    const subgroup = await screen.findByRole('region', { name: 'Soci' })
    expect(within(subgroup).getByText('Non ricevuto')).toBeInTheDocument()
    expect(within(subgroup).queryByRole('button')).not.toBeInTheDocument()
  })

  it('hides cancelled requests and, with only cancelled ones, keeps the tab as today (AC-004)', async () => {
    fetchListMock.mockResolvedValue({
      requests: [buildRequest({ id: 1, title: 'Annullata', status: 'cancelled' }), buildRequest({ id: 2, title: 'Chiusa', status: 'completed' })],
      canCreate: true,
    })
    const { unmount } = renderPanel()
    expect(await screen.findByRole('article', { name: 'Chiusa' })).toBeInTheDocument()
    expect(screen.queryByRole('article', { name: 'Annullata' })).not.toBeInTheDocument()
    unmount()

    fetchListMock.mockResolvedValue({ requests: [buildRequest({ status: 'cancelled' })], canCreate: true })
    renderPanel()
    expect(await screen.findByText('documents-section work_order 5 true')).toBeInTheDocument()
    await waitFor(() => expect(fetchListMock).toHaveBeenCalledTimes(2))
    expect(screen.queryByRole('heading', { name: 'Documenti da checklist' })).not.toBeInTheDocument()
    expect(screen.queryByRole('heading', { name: 'Altri documenti' })).not.toBeInTheDocument()
  })

  it('opens the preview of a current file without the review actions (AC-005)', async () => {
    previewMock.mockResolvedValue({ kind: 'none', reason: 'unsupported' })
    fetchListMock.mockResolvedValue({ requests: [nestedRequest()], canCreate: true })
    renderPanel()

    fireEvent.click(await screen.findByRole('button', { name: 'Anteprima di visura_2026.pdf' }))

    const dialog = await screen.findByRole('dialog')
    expect(within(dialog).queryByRole('button', { name: 'Approva' })).not.toBeInTheDocument()
    expect(within(dialog).queryByRole('button', { name: 'Rifiuta' })).not.toBeInTheDocument()
    expect(within(dialog).queryByRole('button', { name: 'File successivo' })).not.toBeInTheDocument()
  })

  it('without the permission shows only the uploads and never calls the requests endpoint (AC-006)', () => {
    canMock.mockImplementation((permission) => permission !== 'document-requests.viewAny')
    renderPanel()

    expect(screen.getByText('documents-section work_order 5 true')).toBeInTheDocument()
    expect(screen.queryByRole('heading')).not.toBeInTheDocument()
    expect(fetchListMock).not.toHaveBeenCalled()
  })

  it('on a load error shows retry and keeps the uploads usable (AC-008)', async () => {
    fetchListMock.mockRejectedValueOnce(httpError(500, { success: false, message: 'boom' }))
    renderPanel()

    expect(await screen.findByRole('alert')).toHaveTextContent('Impossibile caricare i documenti da checklist.')
    expect(screen.getByText('documents-section work_order 5 true')).toBeInTheDocument()

    fetchListMock.mockResolvedValue({ requests: [nestedRequest()], canCreate: true })
    fireEvent.click(screen.getByRole('button', { name: 'Riprova' }))
    expect(await screen.findByRole('article', { name: 'Pratica bando' })).toBeInTheDocument()
  })

  it('dates each request next to its title: sent date, or creation date while not sent (AC-011)', async () => {
    fetchListMock.mockResolvedValue({
      requests: [
        buildRequest({ id: 1, title: 'Prima', sent_at: '2027-03-01T10:00:00Z' }),
        buildRequest({ id: 2, title: 'Seconda', status: 'draft', sent_at: null, created_at: '2027-05-20T09:00:00Z' }),
      ],
      canCreate: true,
    })
    renderPanel()

    const first = await screen.findByRole('article', { name: 'Prima' })
    expect(within(first).getByText(/^Inviata il .*2027$/)).toHaveTextContent('03')
    const second = screen.getByRole('article', { name: 'Seconda' })
    expect(within(second).getByText(/^Creata il .*2027$/)).toHaveTextContent('05')
  })

  it('lists the items without a group under "Nessun gruppo" inside their request (AC-009)', async () => {
    fetchListMock.mockResolvedValue({ requests: [nestedRequest()], canCreate: true })
    renderPanel()

    const request = await screen.findByRole('article', { name: 'Pratica bando' })
    const ungrouped = within(request).getByRole('region', { name: 'Nessun gruppo' })
    expect(within(ungrouped).getByText('Delega')).toBeInTheDocument()
  })
})
