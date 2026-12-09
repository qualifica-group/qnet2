/**
 * Localized strings of the file preview dialog shared by attachments and document requests (spec 0437).
 * Mirrors `it-file-preview.ts` 1:1.
 */
export const filePreview = {
  button: 'Preview',
  label: 'Preview of {{name}}',
  frameTitle: 'Preview of {{name}}',
  loading: 'Loading the file…',
  error: 'Could not load the preview of the file.',
  pdfError: 'Could not show the PDF: download it to open it.',
  pages_one: '{{count}} page',
  pages_other: '{{count}} pages',
  zoomIn: 'Zoom in',
  zoomOut: 'Zoom out',
  previous: 'Previous file',
  next: 'Next file',
  position: '{{current}} of {{total}}',
  textOnly: 'Only the text of the document: layout and images show when you download the file.',
  textTruncated: 'Only the beginning of the text: download the file to read it all.',
  sheetTruncated: 'Only the first rows and columns of the sheet are shown: download the file to see it all.',
  sheetsTruncated: 'Only the first sheets are shown: download the file to see them all.',
  emptySheet: 'The sheet is empty.',
  unavailable: {
    unsupported: 'No preview for this format: download the file to open it.',
    unreadable: 'The file cannot be read for the preview: download it to open it.',
    too_large: 'The file is too large for the preview: download it to open it.',
  },
}
