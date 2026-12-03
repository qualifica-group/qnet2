import { useTranslation } from 'react-i18next'
import { ChevronLeft, ChevronRight, Download } from 'lucide-react'
import { Badge } from '@/components/ui/badge'
import { Button } from '@/components/ui/button'
import { DocumentRequestItemActions } from '@/features/document-requests/document-request-item-actions'
import { statusBadgeVariant } from '@/features/document-requests/document-request-status'
import type { DocumentRequest, DocumentRequestDocument, DocumentRequestItem } from '@/features/document-requests/types'
import { documentRequestFileSource, useDocumentRequestFileDownload } from '@/features/document-requests/use-document-request-file'
import { FilePreviewDialog } from '@/features/file-preview/file-preview-dialog'

function DownloadButton({ requestId, document }: { requestId: number; document: DocumentRequestDocument }) {
  const { t } = useTranslation()
  const { download, downloading } = useDocumentRequestFileDownload(requestId, document)

  return (
    <Button type="button" size="sm" variant="secondary" disabled={downloading} onClick={download}>
      <Download aria-hidden="true" />
      {t('documentRequests.download.button')}
    </Button>
  )
}

interface FileNavigationProps {
  index: number
  total: number
  onIndexChange: (index: number) => void
}

function FileNavigation({ index, total, onIndexChange }: FileNavigationProps) {
  const { t } = useTranslation()

  if (total < 2) {
    return <span />
  }

  return (
    <div className="flex items-center gap-1.5 text-xs text-muted-foreground">
      <Button
        type="button"
        size="icon-sm"
        variant="secondary"
        aria-label={t('filePreview.previous')}
        disabled={index <= 0}
        onClick={() => onIndexChange(index - 1)}
      >
        <ChevronLeft aria-hidden="true" />
      </Button>
      <span className="tabular-nums">{t('filePreview.position', { current: index + 1, total })}</span>
      <Button
        type="button"
        size="icon-sm"
        variant="secondary"
        aria-label={t('filePreview.next')}
        disabled={index >= total - 1}
        onClick={() => onIndexChange(index + 1)}
      >
        <ChevronRight aria-hidden="true" />
      </Button>
    </div>
  )
}

interface DocumentRequestFilePreviewDialogProps {
  request: DocumentRequest
  item: DocumentRequestItem
  /** Position of the shown file in `item.documents`; null = closed. */
  index: number | null
  onIndexChange: (index: number) => void
  onClose: () => void
  /** Hides the item actions (approve, reject, revalidate): the checklist documents tree only views (spec 0443). */
  readOnly?: boolean
}

/**
 * Preview of the files of one item, one at a time (spec 0437, D-4): the file with its status and reason, arrows to
 * the other files of the item, the download and the item actions the user is allowed.
 */
export function DocumentRequestFilePreviewDialog({
  request,
  item,
  index,
  onIndexChange,
  onClose,
  readOnly = false,
}: DocumentRequestFilePreviewDialogProps) {
  const { t } = useTranslation()
  const document = index === null ? undefined : item.documents[index]

  return (
    <FilePreviewDialog
      source={document ? documentRequestFileSource(request.id, document) : null}
      onClose={onClose}
      description={
        document ? (
          <>
            <span>{item.name}</span>
            <Badge variant={statusBadgeVariant(document.status)}>
              {t(`documentRequests.itemStatus.${document.status}`, { defaultValue: document.status })}
            </Badge>
            {document.status_reason ? <span className="break-words">{document.status_reason}</span> : null}
          </>
        ) : null
      }
      footer={
        document && index !== null ? (
          <>
            <FileNavigation index={index} total={item.documents.length} onIndexChange={onIndexChange} />
            <div className="flex flex-wrap items-center justify-end gap-2">
              {readOnly ? null : <DocumentRequestItemActions request={request} item={item} />}
              <DownloadButton requestId={request.id} document={document} />
            </div>
          </>
        ) : null
      }
    />
  )
}
