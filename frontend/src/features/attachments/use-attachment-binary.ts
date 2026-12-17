import { useEffect, useMemo } from 'react'
import { useQuery } from '@tanstack/react-query'
import type { AxiosError } from 'axios'
import { useTranslation } from 'react-i18next'
import { apiErrorMessage } from '@/lib/forbidden-message'
import { toast } from 'sonner'
import {
  attachmentBinaryQueryKey,
  startAttachmentArchive,
  fetchAttachmentBinary,
  fetchAttachmentPreview,
} from '@/features/attachments/api'
import type { Attachment } from '@/features/attachments/types'
import type { FilePreviewSource } from '@/features/file-preview/types'
import { saveBlob } from '@/lib/download'
import { useStartExport } from '@/features/exports/use-start-export'

/**
 * Object URL of an attachment's inline binary, for an `<img>` thumbnail.
 * `null` while loading, on error, or while disabled (non-image files never
 * fetch). The URL is revoked when the blob changes or the tile unmounts.
 */
export function useAttachmentThumbnail(id: number, enabled: boolean): string | null {
  const { data } = useQuery<Blob, AxiosError>({
    queryKey: attachmentBinaryQueryKey(id),
    queryFn: () => fetchAttachmentBinary(id, 'view'),
    enabled,
    // The binary of a stored attachment is immutable (a new upload is a new
    // row), so it never needs a refetch within the session.
    staleTime: Infinity,
  })
  const objectUrl = useMemo(() => (data ? URL.createObjectURL(data) : null), [data])

  // Keyed on the URL itself, so the previous one is released as soon as a new
  // blob replaces it (and on unmount) — never while it is still rendered.
  useEffect(() => {
    if (!objectUrl) {
      return
    }

    return () => URL.revokeObjectURL(objectUrl)
  }, [objectUrl])

  return objectUrl
}

/**
 * Where the preview dialog reads one attachment (spec 0437): the preview endpoint and the inline binary.
 */
export function attachmentFileSource(attachment: Attachment): FilePreviewSource {
  return {
    queryKey: ['attachments', 'file', attachment.id],
    fileName: attachment.original_name,
    fetchPreview: () => fetchAttachmentPreview(attachment.id),
    fetchBlob: () => fetchAttachmentBinary(attachment.id, 'view'),
  }
}

/**
 * Download of one attachment, streamed through the authenticated client (see `fetchAttachmentBinary`), so it
 * cannot be a plain anchor.
 */
export function useAttachmentDownload(attachment: Attachment) {
  const { t, i18n } = useTranslation()

  const download = () => {
    fetchAttachmentBinary(attachment.id, 'download')
      .then((blob) => saveBlob(blob, attachment.original_name))
      .catch((error: unknown) => toast.error(apiErrorMessage(error, t('attachments.errors.download'), i18n)))
  }

  return download
}

/**
 * "Scarica tutti" (spec 0393): the server packs every document of the owner's collection into one ZIP,
 * started like any export (spec 0465): downloaded at once or generated in the background.
 */
export function useAttachmentArchiveDownload(resource: string, id: number, collection: string) {
  const { start, isStarting } = useStartExport()

  return { downloadAll: () => start(() => startAttachmentArchive(resource, id, collection)), isDownloadingAll: isStarting }
}
