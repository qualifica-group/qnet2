/**
 * What the composer needs of the attachment types the server allows (ticket 20): sheets by extension (a browser
 * often reports a CSV as `application/vnd.ms-excel`), everything else by MIME type. The server stays the authority.
 * `accepted_extensions` and `sheet_max_rows` arrive with the extended chat configuration (phase B); until then absent.
 */
export interface AiAttachmentLimits {
  accepts_attachments: boolean
  max_files: number
  accepted_mimes: readonly string[]
  accepted_extensions?: readonly string[]
  /** Rows of a sheet the assistant reads; absent: the notice does not name a number. */
  sheet_max_rows?: number
}

function extensionOf(name: string): string {
  const dot = name.lastIndexOf('.')
  return dot < 0 ? '' : name.slice(dot + 1).toLowerCase()
}

export function isSheetFile(file: File, limits: AiAttachmentLimits): boolean {
  return (limits.accepted_extensions ?? []).includes(extensionOf(file.name))
}

export function isAcceptedFile(file: File, limits: AiAttachmentLimits): boolean {
  return isSheetFile(file, limits) || limits.accepted_mimes.includes(file.type)
}

export function acceptAttribute(limits: AiAttachmentLimits): string {
  return [...(limits.accepted_extensions ?? []).map((extension) => `.${extension}`), ...limits.accepted_mimes].join(',')
}

/** The attach button exists only when at least one type is allowed (spec 0347 D-15, ticket 20). */
export function canAttachFiles(limits: AiAttachmentLimits): boolean {
  const typeCount = limits.accepted_mimes.length + (limits.accepted_extensions ?? []).length
  return limits.accepts_attachments && limits.max_files > 0 && typeCount > 0
}
