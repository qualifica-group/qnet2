import { useState } from 'react'
import { useTranslation } from 'react-i18next'
import { Download, Eye } from 'lucide-react'
import { Badge } from '@/components/ui/badge'
import { Button } from '@/components/ui/button'
import { DocumentRequestFilePreviewDialog } from '@/features/document-requests/document-request-file-preview-dialog'
import { DocumentRequestItemActions } from '@/features/document-requests/document-request-item-actions'
import { statusBadgeVariant } from '@/features/document-requests/document-request-status'
import type { DocumentRequest, DocumentRequestDocument, DocumentRequestItem } from '@/features/document-requests/types'
import { useDocumentRequestFileDownload } from '@/features/document-requests/use-document-request-file'
import { formatBytes } from '@/features/attachments/format-bytes'

interface DocumentFileProps {
  requestId: number
  document: DocumentRequestDocument
  onPreview: () => void
}

function DocumentFile({ requestId, document, onPreview }: DocumentFileProps) {
  const { t } = useTranslation()
  const { download, downloading } = useDocumentRequestFileDownload(requestId, document)

  return (
    <li className="flex flex-wrap items-center gap-2 text-muted-foreground">
      <span className="min-w-0 flex-1 break-all">
        {document.original_name}
        {document.size_bytes !== null ? ` (${formatBytes(document.size_bytes)})` : ''}
      </span>
      <Button
        type="button"
        size="sm"
        variant="secondary"
        aria-label={t('filePreview.label', { name: document.original_name })}
        onClick={onPreview}
      >
        <Eye aria-hidden="true" />
        {t('filePreview.button')}
      </Button>
      <Button
        type="button"
        size="sm"
        variant="secondary"
        disabled={downloading}
        aria-label={t('documentRequests.download.label', { name: document.original_name })}
        onClick={download}
      >
        <Download aria-hidden="true" />
        {t('documentRequests.download.button')}
      </Button>
    </li>
  )
}

/** One item: status, reason, its files (preview and download) and its actions (spec 0429, 0432, 0437). */
export function DocumentRequestItemRow({ request, item }: { request: DocumentRequest; item: DocumentRequestItem }) {
  const { t } = useTranslation()
  const [previewIndex, setPreviewIndex] = useState<number | null>(null)

  return (
    <li className="flex flex-col gap-1 px-3 py-1.5 text-xs">
      <div className="flex flex-wrap items-center gap-2">
        <span className="min-w-0 flex-1 break-words font-medium">
          {item.name}
          {item.is_required ? null : (
            <span className="ml-1 font-normal text-muted-foreground">({t('documentRequests.items.optional')})</span>
          )}
        </span>
        <span className="text-muted-foreground">{t('documentRequests.items.files', { count: item.documents_count })}</span>
        <Badge variant={statusBadgeVariant(item.status)}>
          {t(`documentRequests.itemStatus.${item.status}`, { defaultValue: item.status })}
        </Badge>
      </div>
      {item.status_reason ? (
        <p className="break-words text-muted-foreground">
          {t('documentRequests.items.reason')}: {item.status_reason}
        </p>
      ) : null}
      {item.documents.length > 0 ? (
        <ul className="flex flex-col gap-1">
          {item.documents.map((document, index) => (
            <DocumentFile key={document.id} requestId={request.id} document={document} onPreview={() => setPreviewIndex(index)} />
          ))}
        </ul>
      ) : null}
      <DocumentRequestItemActions request={request} item={item} />
      <DocumentRequestFilePreviewDialog
        request={request}
        item={item}
        index={previewIndex}
        onIndexChange={setPreviewIndex}
        onClose={() => setPreviewIndex(null)}
      />
    </li>
  )
}
