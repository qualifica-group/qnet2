import { useEffect, useRef, useState } from 'react'
import { useTranslation } from 'react-i18next'
import { Document, Page, pdfjs } from 'react-pdf'
import 'react-pdf/dist/Page/AnnotationLayer.css'
import 'react-pdf/dist/Page/TextLayer.css'
import workerUrl from 'pdfjs-dist/build/pdf.worker.min.mjs?worker&url'
import { ZoomIn, ZoomOut } from 'lucide-react'
import { Button } from '@/components/ui/button'

pdfjs.GlobalWorkerOptions.workerSrc = workerUrl

const ZOOM_STEPS = [0.5, 0.75, 1, 1.25, 1.5, 2] as const
const DEFAULT_ZOOM_INDEX = 2
const MIN_PAGE_WIDTH_PX = 200
/** Width changes below this are ignored: redrawing every page for a few pixels makes the PDF flicker. */
const RESIZE_THRESHOLD_PX = 24

/** Content width of the scroll box, kept up to date while the dialog resizes. */
function useContainerWidth() {
  const ref = useRef<HTMLDivElement>(null)
  const [width, setWidth] = useState(0)

  useEffect(() => {
    const element = ref.current
    if (!element) {
      return
    }
    const observer = new ResizeObserver(([entry]) => {
      if (entry) {
        const next = Math.floor(entry.contentRect.width)
        setWidth((current) => (Math.abs(current - next) < RESIZE_THRESHOLD_PX ? current : next))
      }
    })
    observer.observe(element)

    return () => observer.disconnect()
  }, [])

  return { ref, width }
}

interface FilePreviewPdfViewerProps {
  file: Blob
  title: string
}

/**
 * PDF pages drawn with PDF.js inside the preview dialog (spec 0437, D-2), as in the DocumentiOk backoffice: the preview works
 * even when the browser is set to download PDFs. Loaded lazily, only when a PDF is opened.
 */
export default function FilePreviewPdfViewer({ file, title }: FilePreviewPdfViewerProps) {
  const { t } = useTranslation()
  const [pages, setPages] = useState(0)
  const [zoomIndex, setZoomIndex] = useState(DEFAULT_ZOOM_INDEX)
  const [failed, setFailed] = useState(false)
  const { ref, width } = useContainerWidth()
  const zoom = ZOOM_STEPS[zoomIndex] ?? 1
  const pageWidth = Math.max(width, MIN_PAGE_WIDTH_PX) * zoom

  if (failed) {
    return (
      <p role="alert" className="text-xs text-destructive">
        {t('filePreview.pdfError')}
      </p>
    )
  }

  return (
    // min-w-0: the dialog grid must not widen to fit the pages; a zoom over 100% scrolls inside the box.
    <div className="flex min-w-0 flex-col gap-2">
      <div className="flex items-center justify-end gap-1.5 text-xs text-muted-foreground">
        {pages > 0 ? <span className="mr-auto">{t('filePreview.pages', { count: pages })}</span> : null}
        <Button
          type="button"
          variant="secondary"
          size="icon-sm"
          aria-label={t('filePreview.zoomOut')}
          disabled={zoomIndex <= 0}
          onClick={() => setZoomIndex((index) => index - 1)}
        >
          <ZoomOut aria-hidden="true" />
        </Button>
        <span className="w-10 text-center tabular-nums">{Math.round(zoom * 100)}%</span>
        <Button
          type="button"
          variant="secondary"
          size="icon-sm"
          aria-label={t('filePreview.zoomIn')}
          disabled={zoomIndex >= ZOOM_STEPS.length - 1}
          onClick={() => setZoomIndex((index) => index + 1)}
        >
          <ZoomIn aria-hidden="true" />
        </Button>
      </div>
      <section
        ref={ref}
        aria-label={title}
        className="max-h-[calc(100vh-18rem)] min-h-64 overflow-auto rounded-lg border bg-surface p-3 [scrollbar-gutter:stable]"
      >
        <Document
          file={file}
          onLoadSuccess={({ numPages }) => setPages(numPages)}
          onLoadError={() => setFailed(true)}
          loading={<p className="text-xs text-muted-foreground">{t('filePreview.loading')}</p>}
        >
          {width > 0
            ? Array.from({ length: pages }, (_, index) => (
                <Page key={index + 1} pageNumber={index + 1} width={pageWidth} className="mx-auto mb-3 w-fit shadow-sm" />
              ))
            : null}
        </Document>
      </section>
    </div>
  )
}
