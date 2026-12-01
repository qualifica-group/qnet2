/** One sheet of a spreadsheet preview: the first rows and columns, as the file formats them (spec 0437). */
export interface FilePreviewSheet {
  name: string
  rows: string[][]
  truncated: boolean
}

/** How a file is shown in its preview (spec 0437); `data_url` null = show the bytes the caller serves. */
export type FilePreview =
  | { kind: 'pdf' | 'image'; data_url: string | null }
  | { kind: 'text'; text: string; truncated: boolean }
  | { kind: 'sheet'; sheets: FilePreviewSheet[]; truncated: boolean }
  | { kind: 'none'; reason: 'unsupported' | 'unreadable' | 'too_large' }

/** Where the preview of one file comes from: the backend description and, for PDF and images, its bytes. */
export interface FilePreviewSource {
  /** Unique per file: prefix of the two cached queries. */
  queryKey: readonly unknown[]
  fileName: string
  fetchPreview: () => Promise<FilePreview>
  fetchBlob: () => Promise<Blob>
}
