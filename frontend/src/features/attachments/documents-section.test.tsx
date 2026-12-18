import { afterEach, beforeAll, beforeEach, describe, expect, it, vi } from 'vitest'
import type { ReactElement } from 'react'
import { fireEvent, render, screen, waitFor, within } from '@testing-library/react'
import { QueryClient, QueryClientProvider } from '@tanstack/react-query'
import { AxiosError } from 'axios'
import i18n from '@/i18n'
import { ConfirmDialogProvider } from '@/components/confirm-dialog'
import { DocumentsSection } from '@/features/attachments/documents-section'
import type { Attachment, AttachmentList } from '@/features/attachments/types'

/**
 * Documents section (shared, self-fetching Attachment API consumer): list
 * render (image thumbnail vs. non-image icon), empty/error states, upload,
 * delete-through-confirm, and that thumbnail/preview/download stream the
 * binary through the authenticated client instead of pointing the DOM at the
 * `view_url`/`download_url` endpoints (which answer 401 without the Bearer
 * token the browser never sends on a DOM-issued request).
 */

const DROPZONE_LABEL = 'Drop one or more files here or click to browse'
const OBJECT_URL = 'blob:mock-object-url'

/** A refused upload as axios rejects it: status plus the backend envelope. */
function uploadRejection(status: number, errors?: Record<string, string[]>) {
  return new AxiosError('error', String(status), undefined, undefined, {
    status,
    data: errors ? { success: false, message: 'Validation failed', errors } : {},
  } as never)
}

const listAttachmentsMock = vi.fn()
const uploadAttachmentMock = vi.fn()
const deleteAttachmentMock = vi.fn()
const fetchAttachmentBinaryMock = vi.fn()
const fetchAttachmentPreviewMock = vi.fn()
const downloadAttachmentArchiveMock = vi.fn()
const saveBlobMock = vi.fn()
const markAttachmentsReadMock = vi.fn()

vi.mock('@/features/attachments/api', () => ({
  attachmentsQueryKey: (resource: string, id: number, collection: string) =>
    ['attachments', resource, id, collection] as const,
  attachmentBinaryQueryKey: (id: number) => ['attachment-binary', id] as const,
  listAttachments: (...args: unknown[]) => listAttachmentsMock(...args),
  uploadAttachment: (...args: unknown[]) => uploadAttachmentMock(...args),
  deleteAttachment: (...args: unknown[]) => deleteAttachmentMock(...args),
  fetchAttachmentBinary: (...args: unknown[]) => fetchAttachmentBinaryMock(...args),
  fetchAttachmentPreview: (...args: unknown[]) => fetchAttachmentPreviewMock(...args),
  startAttachmentArchive: (...args: unknown[]) => downloadAttachmentArchiveMock(...args),
  markAttachmentsRead: (...args: unknown[]) => markAttachmentsReadMock(...args),
}))

vi.mock('@/features/exports/use-start-export', () => ({
  useStartExport: () => ({ start: (begin: () => Promise<unknown>) => void begin(), isStarting: false }),
}))

vi.mock('@/lib/download', () => ({
  saveBlob: (...args: unknown[]) => saveBlobMock(...args),
}))

function attachment(overrides: Partial<Attachment> = {}): Attachment {
  return {
    id: 1,
    collection: 'documents',
    original_name: 'contract.pdf',
    mime_type: 'application/pdf',
    extension: 'pdf',
    size: 2048,
    attachable_type: 'opportunity',
    attachable_id: 42,
    uploaded_by: 9,
    download_url: 'https://api.test/api/attachments/1/download',
    view_url: 'https://api.test/api/attachments/1/view',
    created_at: '2026-07-20T10:00:00.000Z',
    ...overrides,
  }
}

// REQUIREMENT CHANGED (spec 0343): the list carries the legacy link beside the documents;
// (2026-11-19) and the unread count of the Documenti tab.
function documentList(documents: Attachment[], legacyUrl: string | null = null): AttachmentList {
  return { documents, legacyUrl, unread: 0 }
}

function renderSection(ui: ReactElement) {
  const client = new QueryClient({ defaultOptions: { queries: { retry: false } } })
  return render(
    <QueryClientProvider client={client}>
      <ConfirmDialogProvider>{ui}</ConfirmDialogProvider>
    </QueryClientProvider>,
  )
}

beforeAll(async () => {
  await i18n.changeLanguage('en')
  // jsdom implements neither: the blob URL is the whole point of these paths.
  URL.createObjectURL = vi.fn(() => OBJECT_URL)
  URL.revokeObjectURL = vi.fn()
})

beforeEach(() => {
  listAttachmentsMock.mockReset()
  uploadAttachmentMock.mockReset()
  deleteAttachmentMock.mockReset()
  saveBlobMock.mockReset()
  markAttachmentsReadMock.mockReset()
  markAttachmentsReadMock.mockResolvedValue(0)
  fetchAttachmentBinaryMock.mockReset()
  fetchAttachmentBinaryMock.mockResolvedValue(new Blob(['binary']))
})

afterEach(() => {
  vi.unstubAllGlobals()
})

describe('DocumentsSection', () => {
  it('renders an image thumbnail for image documents and an icon for other files', async () => {
    listAttachmentsMock.mockResolvedValue(
      documentList([
        attachment({ id: 1, original_name: 'photo.png', mime_type: 'image/png' }),
        attachment({ id: 2, original_name: 'contract.pdf', mime_type: 'application/pdf' }),
      ]),
    )

    renderSection(
      <DocumentsSection resource="opportunity" id={42} canUpload={false} canDelete={false} />,
    )

    await waitFor(() => expect(screen.getByText('photo.png')).toBeInTheDocument())
    expect(screen.getByText('contract.pdf')).toBeInTheDocument()

    const images = await screen.findAllByRole('img')
    expect(images).toHaveLength(1)
    // The thumbnail comes from the authenticated fetch, never from `view_url`.
    expect(images[0]).toHaveAttribute('src', OBJECT_URL)
    expect(fetchAttachmentBinaryMock).toHaveBeenCalledWith(1, 'view')
    expect(fetchAttachmentBinaryMock).not.toHaveBeenCalledWith(2, 'view')
    expect(listAttachmentsMock).toHaveBeenCalledWith('opportunity', 42, 'documents')
  })

  it('shows the uploader as an avatar that names them on hover, and nothing when unknown', async () => {
    listAttachmentsMock.mockResolvedValue(
      documentList([
        attachment({ id: 1, original_name: 'signed.pdf', uploader: { id: 9, name: 'Mario Rossi', avatar_url: null } }),
        attachment({ id: 2, original_name: 'legacy.pdf', uploaded_by: null, uploader: null }),
      ]),
    )

    renderSection(<DocumentsSection resource="work-order" id={42} canUpload={false} canDelete={false} />)

    const signed = (await screen.findByText('signed.pdf')).closest('li') as HTMLElement
    expect(within(signed).getByRole('button', { name: "View Mario Rossi's profile" })).toHaveTextContent('MR')
    const legacy = screen.getByText('legacy.pdf').closest('li') as HTMLElement
    expect(within(legacy).queryByRole('button', { name: /profile/ })).not.toBeInTheDocument()
  })

  it('marks the shown documents read: the row badge counts only unread files', async () => {
    listAttachmentsMock.mockResolvedValue(documentList([attachment({ id: 1, original_name: 'seen.pdf' })]))

    renderSection(<DocumentsSection resource="opportunity" id={42} canUpload={false} canDelete={false} />)

    await screen.findByText('seen.pdf')
    await waitFor(() => expect(markAttachmentsReadMock).toHaveBeenCalledWith('opportunity', 42, 'documents'))
  })

  it('re-reads the list once something became read: the Documenti tab count travels with it', async () => {
    listAttachmentsMock.mockResolvedValue(documentList([attachment({ id: 1, original_name: 'new.pdf' })]))
    markAttachmentsReadMock.mockResolvedValueOnce(1)

    renderSection(<DocumentsSection resource="opportunity" id={42} canUpload={false} canDelete={false} />)

    await screen.findByText('new.pdf')
    await waitFor(() => expect(listAttachmentsMock).toHaveBeenCalledTimes(2))
    await waitFor(() => expect(markAttachmentsReadMock).toHaveBeenCalledTimes(2))
  })

  it('shows the empty state when there are no documents', async () => {
    listAttachmentsMock.mockResolvedValue(documentList([]))

    renderSection(
      <DocumentsSection resource="opportunity" id={42} canUpload={false} canDelete={false} />,
    )

    await waitFor(() => expect(screen.getByText('No documents yet.')).toBeInTheDocument())
  })

  it('shows the error state with a retry action', async () => {
    listAttachmentsMock.mockRejectedValue(new Error('network error'))

    renderSection(
      <DocumentsSection resource="opportunity" id={42} canUpload={false} canDelete={false} />,
    )

    await waitFor(() =>
      expect(screen.getByText('Unable to load the documents. Please try again.')).toBeInTheDocument(),
    )
    expect(screen.getByRole('button', { name: 'Retry' })).toBeInTheDocument()
  })

  // REQUIREMENT CHANGED (spec 0437, user decision 2026-11-30): the preview opens the shared preview dialog
  // instead of a new browser tab.
  it('previews in the preview dialog what the backend describes', async () => {
    listAttachmentsMock.mockResolvedValue(documentList([attachment()]))
    fetchAttachmentPreviewMock.mockResolvedValue({ kind: 'text', text: 'Contenuto del documento', truncated: false })

    renderSection(
      <DocumentsSection resource="opportunity" id={42} canUpload={false} canDelete={false} />,
    )

    fireEvent.click(await screen.findByRole('button', { name: 'Preview' }))

    const dialog = await screen.findByRole('dialog')
    expect(await within(dialog).findByText('Contenuto del documento')).toBeInTheDocument()
    expect(fetchAttachmentPreviewMock).toHaveBeenCalledWith(1)
    fireEvent.click(within(dialog).getByRole('button', { name: 'Download' }))
    await waitFor(() => expect(fetchAttachmentBinaryMock).toHaveBeenCalledWith(1, 'download'))
  })

  // REQUIREMENT CHANGED (spec 0437): a failed preview is told inside the dialog, no tab to close.
  it('shows the error in the dialog when the preview fails', async () => {
    listAttachmentsMock.mockResolvedValue(documentList([attachment()]))
    fetchAttachmentPreviewMock.mockRejectedValue(new Error('forbidden'))

    renderSection(
      <DocumentsSection resource="opportunity" id={42} canUpload={false} canDelete={false} />,
    )

    fireEvent.click(await screen.findByRole('button', { name: 'Preview' }))

    const dialog = await screen.findByRole('dialog')
    expect(await within(dialog).findByRole('alert')).toHaveTextContent('Could not load the preview of the file.')
  })

  it('downloads through the authenticated binary fetch, keeping the original name', async () => {
    listAttachmentsMock.mockResolvedValue(documentList([attachment()]))

    renderSection(
      <DocumentsSection resource="opportunity" id={42} canUpload={false} canDelete={false} />,
    )

    fireEvent.click(await screen.findByRole('button', { name: 'Download' }))

    await waitFor(() => expect(fetchAttachmentBinaryMock).toHaveBeenCalledWith(1, 'download'))
    expect(saveBlobMock).toHaveBeenCalledWith(expect.any(Blob), 'contract.pdf')
  })

  it('starts the ZIP of every document from two files up (spec 0393, task 427111)', async () => {
    downloadAttachmentArchiveMock.mockResolvedValue({ status: 'completed' })
    listAttachmentsMock.mockResolvedValue(
      documentList([attachment(), attachment({ id: 2, original_name: 'quote.pdf' })]),
    )

    renderSection(
      <DocumentsSection resource="opportunity" id={42} canUpload={false} canDelete={false} />,
    )

    fireEvent.click(await screen.findByRole('button', { name: 'Download all' }))

    await waitFor(() => expect(downloadAttachmentArchiveMock).toHaveBeenCalledWith('opportunity', 42, 'documents'))
  })

  it('offers no "Download all" for a single document (spec 0393)', async () => {
    listAttachmentsMock.mockResolvedValue(documentList([attachment()]))

    renderSection(
      <DocumentsSection resource="opportunity" id={42} canUpload={false} canDelete={false} />,
    )

    expect(await screen.findByText('contract.pdf')).toBeInTheDocument()
    expect(screen.queryByRole('button', { name: 'Download all' })).not.toBeInTheDocument()
  })

  it('uploads the dropped/selected file and refreshes the list', async () => {
    listAttachmentsMock.mockResolvedValue(documentList([]))
    uploadAttachmentMock.mockResolvedValue(attachment())

    renderSection(
      <DocumentsSection resource="opportunity" id={42} canUpload canDelete={false} />,
    )

    await waitFor(() => expect(screen.getByText('No documents yet.')).toBeInTheDocument())

    const file = new File(['%PDF-1.4'], 'contract.pdf', { type: 'application/pdf' })
    fireEvent.change(screen.getByLabelText(DROPZONE_LABEL), {
      target: { files: [file] },
    })

    await waitFor(() =>
      expect(uploadAttachmentMock).toHaveBeenCalledWith({
        resource: 'opportunity',
        id: 42,
        collection: 'documents',
        file,
      }),
    )
    await waitFor(() => expect(listAttachmentsMock).toHaveBeenCalledTimes(2))
  })

  it('accepts a multiple selection and uploads every file once', async () => {
    listAttachmentsMock.mockResolvedValue(documentList([]))
    uploadAttachmentMock.mockResolvedValue(attachment())

    renderSection(
      <DocumentsSection resource="opportunity" id={42} canUpload canDelete={false} />,
    )

    await waitFor(() => expect(screen.getByText('No documents yet.')).toBeInTheDocument())

    const input = screen.getByLabelText(DROPZONE_LABEL)
    expect(input).toHaveAttribute('multiple')

    const first = new File(['%PDF-1.4'], 'contract.pdf', { type: 'application/pdf' })
    const second = new File(['data'], 'photo.png', { type: 'image/png' })
    fireEvent.change(input, { target: { files: [first, second] } })

    await waitFor(() => expect(uploadAttachmentMock).toHaveBeenCalledTimes(2))
    expect(uploadAttachmentMock).toHaveBeenNthCalledWith(1, expect.objectContaining({ file: first }))
    expect(uploadAttachmentMock).toHaveBeenNthCalledWith(2, expect.objectContaining({ file: second }))
    await waitFor(() => expect(listAttachmentsMock).toHaveBeenCalledTimes(2))
  })

  it('keeps the successful uploads and lists each failed file of a batch with its reason', async () => {
    listAttachmentsMock.mockResolvedValue(documentList([]))
    uploadAttachmentMock
      .mockResolvedValueOnce(attachment())
      .mockRejectedValueOnce(uploadRejection(413))
      .mockRejectedValueOnce(
        uploadRejection(422, { file: ['The file exceeds the maximum size of 10 MB.'] }),
      )
      .mockRejectedValueOnce(new Error('Network Error'))

    renderSection(
      <DocumentsSection resource="opportunity" id={42} canUpload canDelete={false} />,
    )

    await waitFor(() => expect(screen.getByText('No documents yet.')).toBeInTheDocument())

    fireEvent.change(screen.getByLabelText(DROPZONE_LABEL), {
      target: {
        files: [
          new File(['%PDF-1.4'], 'contract.pdf', { type: 'application/pdf' }),
          new File(['data'], 'huge.zip', { type: 'application/zip' }),
          new File(['data'], 'scan.pdf', { type: 'application/pdf' }),
          new File(['data'], 'offline.pdf', { type: 'application/pdf' }),
        ],
      },
    })

    const alert = await screen.findByRole('alert')
    expect(alert).toHaveTextContent('Unable to upload 3 files. The others were uploaded.')
    const reasons = within(alert).getAllByRole('listitem').map((item) => item.textContent)
    expect(reasons).toEqual([
      'huge.zip: The file exceeds the maximum allowed size: make it smaller (for example by compressing the PDF) and try again.',
      'scan.pdf: The file exceeds the maximum size of 10 MB.',
      'offline.pdf',
    ])
    expect(listAttachmentsMock).toHaveBeenCalledTimes(2)
  })

  it('does not claim other files were uploaded when every file of the batch fails', async () => {
    listAttachmentsMock.mockResolvedValue(documentList([]))
    uploadAttachmentMock.mockRejectedValueOnce(
      uploadRejection(422, { file: ['The file field must be a file of type: pdf.'] }),
    )

    renderSection(
      <DocumentsSection resource="opportunity" id={42} canUpload canDelete={false} />,
    )

    await waitFor(() => expect(screen.getByText('No documents yet.')).toBeInTheDocument())

    fireEvent.change(screen.getByLabelText(DROPZONE_LABEL), {
      target: { files: [new File(['MZ'], 'tool.exe', { type: 'application/x-msdownload' })] },
    })

    const alert = await screen.findByRole('alert')
    expect(alert).toHaveTextContent('Unable to upload the file.')
    expect(alert).not.toHaveTextContent('The others were uploaded.')
    expect(within(alert).getByRole('listitem')).toHaveTextContent(
      'tool.exe: The file field must be a file of type: pdf.',
    )
  })

  it('does not render the dropzone when the caller has no upload permission', async () => {
    listAttachmentsMock.mockResolvedValue(documentList([]))

    renderSection(
      <DocumentsSection resource="opportunity" id={42} canUpload={false} canDelete={false} />,
    )

    await waitFor(() => expect(screen.getByText('No documents yet.')).toBeInTheDocument())
    expect(screen.queryByLabelText(DROPZONE_LABEL)).not.toBeInTheDocument()
  })

  it('deletes a document after the confirm dialog is accepted', async () => {
    listAttachmentsMock.mockResolvedValue(documentList([attachment()]))
    deleteAttachmentMock.mockResolvedValue(undefined)

    renderSection(
      <DocumentsSection resource="opportunity" id={42} canUpload={false} canDelete />,
    )

    const deleteButton = await screen.findByRole('button', { name: 'Delete document' })
    fireEvent.click(deleteButton)

    const dialog = await screen.findByRole('alertdialog')
    fireEvent.click(within(dialog).getByRole('button', { name: 'Delete document' }))

    await waitFor(() => expect(deleteAttachmentMock).toHaveBeenCalledWith(1))
    await waitFor(() => expect(listAttachmentsMock).toHaveBeenCalledTimes(2))
  })

  it('does not delete when the confirm dialog is cancelled', async () => {
    listAttachmentsMock.mockResolvedValue(documentList([attachment()]))

    renderSection(
      <DocumentsSection resource="opportunity" id={42} canUpload={false} canDelete />,
    )

    const deleteButton = await screen.findByRole('button', { name: 'Delete document' })
    fireEvent.click(deleteButton)

    const dialog = await screen.findByRole('alertdialog')
    fireEvent.click(within(dialog).getByRole('button', { name: 'Cancel' }))

    await waitFor(() => expect(screen.queryByRole('alertdialog')).not.toBeInTheDocument())
    expect(deleteAttachmentMock).not.toHaveBeenCalled()
  })

  it('does not render the delete action when the caller has no delete permission', async () => {
    listAttachmentsMock.mockResolvedValue(documentList([attachment()]))

    renderSection(
      <DocumentsSection resource="opportunity" id={42} canUpload={false} canDelete={false} />,
    )

    await screen.findByText('contract.pdf')
    expect(screen.queryByRole('button', { name: 'Delete document' })).not.toBeInTheDocument()
  })

  it('links a migrated record to the old QNet, also with no documents (spec 0343)', async () => {
    listAttachmentsMock.mockResolvedValue(documentList([], 'https://legacy.test/manageorder/501'))

    renderSection(
      <DocumentsSection resource="work_order" id={42} canUpload={false} canDelete={false} />,
    )

    const link = await screen.findByRole('link', { name: /Check the old QNet/ })
    expect(screen.getByText("Can't find a document?")).toBeInTheDocument()
    expect(link).toHaveAttribute('href', 'https://legacy.test/manageorder/501')
    expect(link).toHaveAttribute('target', '_blank')
    expect(link).toHaveAttribute('rel', 'noopener noreferrer')
  })

  it('shows no legacy note for a QNet record or a non-web link (spec 0343)', async () => {
    listAttachmentsMock.mockResolvedValue(documentList([attachment()], 'javascript:alert(1)'))

    renderSection(
      <DocumentsSection resource="work_order" id={42} canUpload={false} canDelete={false} />,
    )

    await screen.findByText('contract.pdf')
    expect(screen.queryByText("Can't find a document?")).not.toBeInTheDocument()
    expect(screen.queryByRole('link', { name: /Check the old QNet/ })).not.toBeInTheDocument()
  })
})
