import { beforeEach, describe, expect, it, vi } from 'vitest'
import { fireEvent, render, screen, waitFor, within } from '@testing-library/react'
import { QueryClient, QueryClientProvider } from '@tanstack/react-query'
import type { ReactNode } from 'react'
import '@/i18n'
import { ConfirmDialogProvider } from '@/components/confirm-dialog'
import { buildItem, buildRequest, httpError } from '@/features/document-requests/document-request-fixtures'
import { DocumentRequestsSection } from '@/features/document-requests/document-requests-section'
import type { FilePreview } from '@/features/file-preview/types'
import type {
  DocumentRequest,
  DocumentRequestDocument,
  DocumentRequestList,
} from '@/features/document-requests/types'

const fetchListMock = vi.fn<(workOrderId: number) => Promise<DocumentRequestList>>()
const previewMock = vi.fn<(id: number, documentId: number | string) => Promise<FilePreview>>()
const downloadMock = vi.fn<(id: number, documentId: number | string) => Promise<Blob>>()

vi.mock('@/features/document-requests/api', async (importOriginal) => ({
  ...(await importOriginal<typeof import('@/features/document-requests/api')>()),
  fetchDocumentRequests: (id: number) => fetchListMock(id),
  fetchDocumentRequestFilePreview: (id: number, documentId: number | string) => previewMock(id, documentId),
  downloadDocumentRequestFile: (id: number, documentId: number | string) => downloadMock(id, documentId),
}))
// PDF.js needs a canvas and a worker: jsdom has neither, the viewer is checked in the browser.
vi.mock('@/features/file-preview/file-preview-pdf-viewer', () => ({
  default: ({ title }: { title: string }) => <section aria-label={title}>pdf-pages</section>,
}))
vi.mock('@/features/auth/use-abilities', () => ({ useAbilities: () => ({ can: () => true }) }))

function wrapper() {
  const client = new QueryClient({ defaultOptions: { queries: { retry: false } } })
  return ({ children }: { children: ReactNode }) => (
    <QueryClientProvider client={client}>
      <ConfirmDialogProvider>{children}</ConfirmDialogProvider>
    </QueryClientProvider>
  )
}

function buildDocument(overrides: Partial<DocumentRequestDocument> = {}): DocumentRequestDocument {
  return {
    id: 101,
    slot: 1,
    version: 1,
    is_current: true,
    status: 'ko',
    status_reason: 'Scaduto',
    original_name: 'visura.pdf',
    mime_type: 'application/pdf',
    size_bytes: 2048,
    created_at: '2027-03-02T10:00:00Z',
    ...overrides,
  }
}

const REVIEWER = { update: true, remind: true, cancel: true, review: true, complete: true, refresh_rules: true }

function requestWithFiles(documents: DocumentRequestDocument[], permissions = REVIEWER): DocumentRequest {
  return buildRequest({
    permissions,
    items: [
      buildItem({
        id: 7,
        name: 'Visura',
        status: 'ko',
        documents_count: documents.length,
        documents,
        current_document_id: documents[0]?.id ?? null,
      }),
    ],
  })
}

async function openPreview(request: DocumentRequest, fileName: string) {
  fetchListMock.mockResolvedValue({ requests: [request], canCreate: false })
  render(<DocumentRequestsSection workOrderId={5} />, { wrapper: wrapper() })
  fireEvent.click(await screen.findByRole('button', { name: `Anteprima di ${fileName}` }))
  return screen.findByRole('dialog')
}

describe('preview of the uploaded files (spec 0437)', () => {
  beforeEach(() => {
    vi.clearAllMocks()
    URL.createObjectURL = vi.fn(() => 'blob:preview')
    URL.revokeObjectURL = vi.fn()
    downloadMock.mockResolvedValue(new Blob(['bytes']))
  })

  it('shows the pages of a PDF from the downloaded bytes, with the file status (AC-001, AC-006)', async () => {
    previewMock.mockResolvedValue({ kind: 'pdf', data_url: null })
    const dialog = await openPreview(requestWithFiles([buildDocument()]), 'visura.pdf')

    expect(await within(dialog).findByRole('region', { name: 'Anteprima di visura.pdf' })).toHaveTextContent('pdf-pages')
    expect(within(dialog).getByText('Scaduto')).toBeInTheDocument()
    expect(previewMock).toHaveBeenCalledWith(10, 101)
    expect(downloadMock).toHaveBeenCalledWith(10, 101)
  })

  it('shows an image from its downloaded bytes (AC-006)', async () => {
    previewMock.mockResolvedValueOnce({ kind: 'image', data_url: null })
    const dialog = await openPreview(requestWithFiles([buildDocument({ original_name: 'foto.png', mime_type: 'image/png' })]), 'foto.png')

    expect(await within(dialog).findByRole('img', { name: 'Anteprima di foto.png' })).toHaveAttribute('src', 'blob:preview')
  })

  it('uses the data URL of a HEIC photo without downloading it again (AC-006)', async () => {
    previewMock.mockResolvedValue({ kind: 'image', data_url: 'data:image/jpeg;base64,AAA' })
    const dialog = await openPreview(requestWithFiles([buildDocument({ original_name: 'foto.heic', mime_type: 'image/heic' })]), 'foto.heic')

    expect(await within(dialog).findByRole('img')).toHaveAttribute('src', 'data:image/jpeg;base64,AAA')
    expect(downloadMock).not.toHaveBeenCalled()
  })

  it('shows the extracted text of a Word file, and says when it is cut (AC-006)', async () => {
    previewMock.mockResolvedValue({ kind: 'text', text: 'Ragione sociale ACME', truncated: true })
    const dialog = await openPreview(requestWithFiles([buildDocument({ original_name: 'visura.docx' })]), 'visura.docx')

    expect(await within(dialog).findByText('Ragione sociale ACME')).toBeInTheDocument()
    expect(within(dialog).getByText(/Solo l'inizio del testo/)).toBeInTheDocument()
  })

  it('shows one tab per sheet of a spreadsheet (AC-006)', async () => {
    previewMock.mockResolvedValue({
      kind: 'sheet',
      truncated: false,
      sheets: [
        { name: 'Costi', rows: [['Voce', 'Importo'], ['Affitto', '1.234,50']], truncated: false },
        { name: 'Note', rows: [['Ok']], truncated: true },
      ],
    })
    const dialog = await openPreview(requestWithFiles([buildDocument({ original_name: 'costi.xlsx' })]), 'costi.xlsx')

    expect(await within(dialog).findByRole('cell', { name: '1.234,50' })).toBeInTheDocument()
    expect(within(dialog).getByRole('tab', { name: 'Note' })).toBeInTheDocument()
  })

  it.each([
    ['unsupported', /L'anteprima di questo formato non è disponibile/],
    ['too_large', /troppo grande per l'anteprima/],
  ] as const)('explains a missing preview (%s) and keeps the download (AC-006)', async (reason, message) => {
    previewMock.mockResolvedValue({ kind: 'none', reason })
    const dialog = await openPreview(requestWithFiles([buildDocument({ original_name: 'archivio.zip' })]), 'archivio.zip')

    expect(await within(dialog).findByText(message)).toBeInTheDocument()
    expect(within(dialog).getByRole('button', { name: 'Scarica' })).toBeEnabled()
  })

  it('shows an error when the preview cannot be loaded (AC-006)', async () => {
    previewMock.mockRejectedValue(httpError(502, { message: 'DocumentiOk non raggiungibile' }))
    const dialog = await openPreview(requestWithFiles([buildDocument()]), 'visura.pdf')

    expect(await within(dialog).findByRole('alert')).toHaveTextContent("Impossibile caricare l'anteprima del file.")
  })

  it('moves between the files of the item, the arrows disabled at the ends (AC-003)', async () => {
    previewMock.mockResolvedValue({ kind: 'text', text: 'contenuto', truncated: false })
    const documents = [buildDocument(), buildDocument({ id: 102, original_name: 'visura-2.pdf' })]
    const dialog = await openPreview(requestWithFiles(documents), 'visura.pdf')

    expect(within(dialog).getByText('1 di 2')).toBeInTheDocument()
    expect(within(dialog).getByRole('button', { name: 'File precedente' })).toBeDisabled()
    fireEvent.click(within(dialog).getByRole('button', { name: 'File successivo' }))

    expect(await within(dialog).findByRole('heading', { name: 'visura-2.pdf' })).toBeInTheDocument()
    expect(within(dialog).getByRole('button', { name: 'File successivo' })).toBeDisabled()
    await waitFor(() => expect(previewMock).toHaveBeenCalledWith(10, 102))
  })

  it('shows the item actions only with the review permission (AC-004)', async () => {
    previewMock.mockResolvedValue({ kind: 'none', reason: 'unsupported' })
    const dialog = await openPreview(requestWithFiles([buildDocument()]), 'visura.pdf')
    expect(within(dialog).getByRole('button', { name: 'Approva' })).toBeInTheDocument()
  })

  it('hides the item actions without the review permission (AC-004)', async () => {
    previewMock.mockResolvedValue({ kind: 'none', reason: 'unsupported' })
    const dialog = await openPreview(requestWithFiles([buildDocument()], { ...REVIEWER, review: false }), 'visura.pdf')
    expect(within(dialog).queryByRole('button', { name: 'Approva' })).not.toBeInTheDocument()
  })
})
