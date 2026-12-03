import { useState } from 'react'
import { useTranslation } from 'react-i18next'
import { Download, Eye } from 'lucide-react'
import { Button } from '@/components/ui/button'
import { DocumentRequestFilePreviewDialog } from '@/features/document-requests/document-request-file-preview-dialog'
import type { DocumentRequest, DocumentRequestDocument, DocumentRequestItem } from '@/features/document-requests/types'
import { useDocumentRequestFileDownload } from '@/features/document-requests/use-document-request-file'

interface ChecklistDocumentFileProps {
  requestId: number
  document: DocumentRequestDocument
  onPreview: () => void
}

/** File name with icon-only preview and download: status and reasons live in the requests tab. */
function ChecklistDocumentFile({ requestId, document, onPreview }: ChecklistDocumentFileProps) {
  const { t } = useTranslation()
  const { download, downloading } = useDocumentRequestFileDownload(requestId, document)

  return (
    <li className="flex min-w-0 items-center gap-1">
      <span className="min-w-0 truncate text-muted-foreground" title={document.original_name}>
        {document.original_name}
      </span>
      <Button
        type="button"
        size="icon-xs"
        variant="secondary"
        aria-label={t('filePreview.label', { name: document.original_name })}
        title={t('filePreview.button')}
        onClick={onPreview}
      >
        <Eye aria-hidden="true" />
      </Button>
      <Button
        type="button"
        size="icon-xs"
        variant="secondary"
        disabled={downloading}
        aria-label={t('documentRequests.download.label', { name: document.original_name })}
        title={t('documentRequests.download.button')}
        onClick={download}
      >
        <Download aria-hidden="true" />
      </Button>
    </li>
  )
}

interface ChecklistDocumentRowProps {
  request: DocumentRequest
  /** The item with only its current files (`withCurrentDocuments`). */
  item: DocumentRequestItem
}

/** One checklist item in the work order's documents tree: name and current files, view and download only (spec 0443). */
export function ChecklistDocumentRow({ request, item }: ChecklistDocumentRowProps) {
  const { t } = useTranslation()
  const [previewIndex, setPreviewIndex] = useState<number | null>(null)

  return (
    <li className="flex flex-wrap items-center gap-x-3 gap-y-1 px-3 py-1 text-xs">
      <span className="min-w-0 flex-1 break-words font-medium">{item.name}</span>
      {item.documents.length > 0 ? (
        <ul className="flex min-w-0 flex-col items-end gap-1">
          {item.documents.map((document, index) => (
            <ChecklistDocumentFile
              key={document.id}
              requestId={request.id}
              document={document}
              onPreview={() => setPreviewIndex(index)}
            />
          ))}
        </ul>
      ) : (
        <span className="text-muted-foreground">{t('documentRequests.tree.notReceived')}</span>
      )}
      <DocumentRequestFilePreviewDialog
        request={request}
        item={item}
        index={previewIndex}
        onIndexChange={setPreviewIndex}
        onClose={() => setPreviewIndex(null)}
        readOnly
      />
    </li>
  )
}
