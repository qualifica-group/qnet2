import { apiClient } from '@/api/client'
import type { ApiResponse } from '@/api/types'
import type { UserProfileSummary } from '@/components/user-profile-hover-card'
import type { Attachment, AttachmentList } from '@/features/attachments/types'
import type { FilePreview } from '@/features/file-preview/types'
import { filenameFromContentDisposition } from '@/lib/download'

/**
 * TanStack Query key for an attachable owner's document list, scoped by
 * collection so different collections on the same owner never collide.
 */
export function attachmentsQueryKey(resource: string, id: number, collection: string) {
  return ['attachments', resource, id, collection] as const
}

/**
 * The list envelope carries `meta.legacy_url` beside the documents (spec 0343)
 * and each uploader once, with the avatar the documents only reference by id.
 */
interface AttachmentListResponse extends ApiResponse<Attachment[]> {
  meta?: { legacy_url: string | null; unread?: number; uploaders?: UserProfileSummary[] }
}

/** Gives every document its uploader's avatar, sent once per person in `meta.uploaders`. */
function withUploaderAvatars(documents: Attachment[], uploaders: UserProfileSummary[]): Attachment[] {
  const byId = new Map(uploaders.map((uploader) => [uploader.id, uploader]))
  return documents.map((document) =>
    document.uploader ? { ...document, uploader: byId.get(document.uploader.id) ?? document.uploader } : document,
  )
}

/**
 * Lists the attachments of a polymorphic owner (`resource` is the
 * `attachable_type` alias, e.g. `'opportunity'`), optionally narrowed to a
 * named collection.
 */
export async function listAttachments(
  resource: string,
  id: number,
  collection: string,
): Promise<AttachmentList> {
  const { data } = await apiClient.get<AttachmentListResponse>('/attachments', {
    params: { attachable_type: resource, attachable_id: id, collection },
  })
  return {
    documents: withUploaderAvatars(data.data, data.meta?.uploaders ?? []),
    legacyUrl: data.meta?.legacy_url ?? null,
    unread: data.meta?.unread ?? 0,
  }
}

/**
 * Marks the owner's collection read for the current user, so the grids'
 * `documents_count` badge stops counting it. Resolves to how many files
 * became read.
 */
export async function markAttachmentsRead(resource: string, id: number, collection: string): Promise<number> {
  const { data } = await apiClient.post<ApiResponse<{ marked: number }>>('/attachments/read', {
    attachable_type: resource,
    attachable_id: id,
    collection,
  })
  return data.data.marked
}

export interface UploadAttachmentPayload {
  resource: string
  id: number
  collection: string
  file: File
}

/**
 * Uploads a file to a polymorphic owner's collection.
 *
 * Multipart body: axios infers the `multipart/form-data` boundary from the
 * `FormData` instance, so no `Content-Type` is set here (never force one).
 */
export async function uploadAttachment({
  resource,
  id,
  collection,
  file,
}: UploadAttachmentPayload): Promise<Attachment> {
  const formData = new FormData()
  formData.append('file', file)
  formData.append('collection', collection)
  formData.append('attachable_type', resource)
  formData.append('attachable_id', String(id))

  const { data } = await apiClient.post<ApiResponse<Attachment>>('/attachments', formData)
  return data.data
}

/** The two binary endpoints of an attachment: inline preview vs. forced save-as. */
export type AttachmentBinaryMode = 'view' | 'download'

/** TanStack Query key for one attachment's inline binary (thumbnail/preview). */
export function attachmentBinaryQueryKey(id: number) {
  return ['attachment-binary', id] as const
}

/**
 * Streams an attachment's binary through the authenticated axios client.
 *
 * The API authenticates with a Bearer token (localStorage), and the browser
 * never attaches it to a plain `<img src>` / `<a href>` / address-bar
 * navigation: the `view_url`/`download_url` of the resource cannot be handed
 * to the DOM as-is (they answer 401). The bytes are fetched here and reach the
 * DOM as a `blob:` URL instead.
 *
 * Serving a `blob:` URL in a tab runs it under the SPA origin, which would be
 * an XSS vector for active content — harmless here because the server-side
 * allowlist (`config/attachments.php`) accepts no SVG and no HTML.
 */
export async function fetchAttachmentBinary(
  id: number,
  mode: AttachmentBinaryMode,
): Promise<Blob> {
  const { data } = await apiClient.get<Blob>(`/attachments/${id}/${mode}`, {
    responseType: 'blob',
  })
  return data
}

/** How to show one attachment in the preview dialog (spec 0437). */
export async function fetchAttachmentPreview(id: number): Promise<FilePreview> {
  const { data } = await apiClient.get<ApiResponse<FilePreview>>(`/attachments/${id}/preview`)
  return data.data
}

/** Every document of one owner and collection, packed by the server in a single ZIP (spec 0393). */
export async function downloadAttachmentArchive(
  resource: string,
  id: number,
  collection: string,
): Promise<{ blob: Blob; filename: string }> {
  const response = await apiClient.get<Blob>('/attachments/archive', {
    params: { attachable_type: resource, attachable_id: id, collection },
    responseType: 'blob',
  })
  return {
    blob: response.data,
    filename: filenameFromContentDisposition(response.headers['content-disposition']) ?? `documents-${id}.zip`,
  }
}

/** Deletes an attachment (metadata + binary) by id. */
export async function deleteAttachment(id: number): Promise<void> {
  await apiClient.delete(`/attachments/${id}`)
}
