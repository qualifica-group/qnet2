import { useState } from 'react'
import { useTranslation } from 'react-i18next'
import { toast } from 'sonner'
import { downloadDocumentRequestFile, fetchDocumentRequestFilePreview } from '@/features/document-requests/api'
import { documentRequestKeys } from '@/features/document-requests/query-keys'
import type { DocumentRequestDocument } from '@/features/document-requests/types'
import type { FilePreviewSource } from '@/features/file-preview/types'
import { saveBlob } from '@/lib/download'

/** Where the preview dialog reads one file of the request (spec 0437): the preview endpoint and the download. */
export function documentRequestFileSource(requestId: number, document: DocumentRequestDocument): FilePreviewSource {
  return {
    queryKey: documentRequestKeys.file(requestId, document.id),
    fileName: document.original_name,
    fetchPreview: () => fetchDocumentRequestFilePreview(requestId, document.id),
    fetchBlob: () => downloadDocumentRequestFile(requestId, document.id),
  }
}

/** Saves one file of the request under its original name (spec 0429). */
export function useDocumentRequestFileDownload(requestId: number, document: DocumentRequestDocument) {
  const { t } = useTranslation()
  const [downloading, setDownloading] = useState(false)

  async function download() {
    setDownloading(true)
    try {
      saveBlob(await downloadDocumentRequestFile(requestId, document.id), document.original_name)
    } catch {
      toast.error(t('documentRequests.download.error'))
    } finally {
      setDownloading(false)
    }
  }

  return { download: () => void download(), downloading }
}
