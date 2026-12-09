import { lazy, Suspense } from 'react'
import { useTranslation } from 'react-i18next'
import { FilePreviewSheets } from '@/features/file-preview/file-preview-sheet'
import type { FilePreview, FilePreviewSource } from '@/features/file-preview/types'
import { useFileBlob, useFilePreview, useObjectUrl } from '@/features/file-preview/use-file-preview'

// PDF.js is heavy: downloaded only when a PDF preview opens.
const FilePreviewPdfViewer = lazy(() => import('@/features/file-preview/file-preview-pdf-viewer'))

function Message({ children, alert = false }: { children: string; alert?: boolean }) {
  return (
    <p role={alert ? 'alert' : 'status'} className={alert ? 'text-xs text-destructive' : 'text-xs text-muted-foreground'}>
      {children}
    </p>
  )
}

interface BrowserFileProps {
  source: FilePreviewSource
  preview: Extract<FilePreview, { kind: 'pdf' | 'image' }>
}

/** PDF or image shown from the file bytes, or from the JPEG the server made of a HEIC photo. */
function BrowserFile({ source, preview }: BrowserFileProps) {
  const { t } = useTranslation()
  const blob = useFileBlob(source, preview.data_url === null)
  const objectUrl = useObjectUrl(preview.kind === 'image' ? blob.data : undefined)
  const title = t('filePreview.frameTitle', { name: source.fileName })

  if (blob.isError) {
    return <Message alert>{t('filePreview.error')}</Message>
  }
  if (preview.kind === 'pdf') {
    return blob.data ? (
      <Suspense fallback={<Message>{t('filePreview.loading')}</Message>}>
        <FilePreviewPdfViewer file={blob.data} title={title} />
      </Suspense>
    ) : (
      <Message>{t('filePreview.loading')}</Message>
    )
  }

  const image = preview.data_url ?? objectUrl
  return image ? (
    <div className="flex max-h-[calc(100vh-18rem)] min-h-40 justify-center overflow-auto rounded-lg border bg-surface p-2">
      <img src={image} alt={title} className="h-auto max-w-full object-contain" />
    </div>
  ) : (
    <Message>{t('filePreview.loading')}</Message>
  )
}

/**
 * The file as the backend says to show it (spec 0437): PDF pages, image, extracted text, spreadsheet cells, or why
 * there is no preview.
 */
export function FilePreviewBody({ source }: { source: FilePreviewSource }) {
  const { t } = useTranslation()
  const preview = useFilePreview(source)

  if (preview.isError) {
    return <Message alert>{t('filePreview.error')}</Message>
  }
  if (!preview.data) {
    return <Message>{t('filePreview.loading')}</Message>
  }

  const data = preview.data
  switch (data.kind) {
    case 'pdf':
    case 'image':
      return <BrowserFile source={source} preview={data} />
    case 'text':
      return (
        <div className="flex min-w-0 flex-col gap-2">
          <Message>{data.truncated ? t('filePreview.textTruncated') : t('filePreview.textOnly')}</Message>
          <section
            aria-label={t('filePreview.frameTitle', { name: source.fileName })}
            className="max-h-[calc(100vh-20rem)] min-h-40 overflow-auto rounded-lg border bg-card p-3"
          >
            <pre className="whitespace-pre-wrap break-words font-sans text-xs">{data.text}</pre>
          </section>
        </div>
      )
    case 'sheet':
      return <FilePreviewSheets sheets={data.sheets} truncated={data.truncated} />
    case 'none':
      return <Message>{t(`filePreview.unavailable.${data.reason}`)}</Message>
  }
}
