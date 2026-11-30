import type { ReactNode } from 'react'
import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog'
import { FilePreviewBody } from '@/features/file-preview/file-preview-body'
import type { FilePreviewSource } from '@/features/file-preview/types'

interface FilePreviewDialogProps {
  /** The file shown; null = closed. */
  source: FilePreviewSource | null
  onClose: () => void
  /** Line under the file name (e.g. owner, status, reason). */
  description?: ReactNode
  /** Download and any action of the caller. */
  footer: ReactNode
}

/**
 * Preview of one file in a window (spec 0437), as in the DocumentiOk backoffice: PDF pages, images, extracted text,
 * spreadsheet cells. Shared by the attachments and the document requests.
 */
export function FilePreviewDialog({ source, onClose, description, footer }: FilePreviewDialogProps) {
  return (
    <Dialog open={source !== null} onOpenChange={(open) => (open ? undefined : onClose())}>
      {source ? (
        // minmax(0,1fr): wide pages or tables scroll inside the dialog instead of widening it.
        <DialogContent size="lg" className="grid-cols-[minmax(0,1fr)]">
          <DialogHeader className="pr-6">
            <DialogTitle className="break-all">{source.fileName}</DialogTitle>
            {/* Radix wants a description: an empty one keeps the dialog accessible without a subtitle. */}
            <DialogDescription className="flex flex-wrap items-center gap-2">{description}</DialogDescription>
          </DialogHeader>
          {/* Keyed on the file: moving to another file starts from a clean state (zoom, sheet, loading). */}
          <FilePreviewBody key={JSON.stringify(source.queryKey)} source={source} />
          <DialogFooter className="items-center sm:flex-wrap sm:justify-between">{footer}</DialogFooter>
        </DialogContent>
      ) : null}
    </Dialog>
  )
}
