import { describe, expect, it } from 'vitest'
import {
  acceptAttribute,
  canAttachFiles,
  isAcceptedFile,
  isSheetFile,
  type AiAttachmentLimits,
} from '@/features/ai-assistant/attachments/attachment-types'

const SHEETS_ONLY: AiAttachmentLimits = {
  accepts_attachments: true,
  max_files: 3,
  accepted_mimes: ['application/vnd.ms-excel', 'text/csv'],
  accepted_extensions: ['xlsx', 'xls', 'csv'],
}
const WITH_PDF: AiAttachmentLimits = { ...SHEETS_ONLY, accepted_mimes: [...SHEETS_ONLY.accepted_mimes, 'application/pdf'] }

function file(name: string, type: string) {
  return new File(['x'], name, { type })
}

describe('attachment types of the composer', () => {
  it('builds the accept attribute from extensions and MIME types', () => {
    expect(acceptAttribute(WITH_PDF)).toBe('.xlsx,.xls,.csv,application/vnd.ms-excel,text/csv,application/pdf')
  })

  it('accepts a sheet by extension whatever MIME the browser reports', () => {
    expect(isAcceptedFile(file('Elenco.XLSX', ''), SHEETS_ONLY)).toBe(true)
    expect(isAcceptedFile(file('dati.csv', 'application/octet-stream'), SHEETS_ONLY)).toBe(true)
  })

  it('refuses a PDF unless the server lists it', () => {
    expect(isAcceptedFile(file('a.pdf', 'application/pdf'), SHEETS_ONLY)).toBe(false)
    expect(isAcceptedFile(file('a.pdf', 'application/pdf'), WITH_PDF)).toBe(true)
  })

  it('tells sheets from other files', () => {
    expect(isSheetFile(file('a.xls', 'application/vnd.ms-excel'), SHEETS_ONLY)).toBe(true)
    expect(isSheetFile(file('a.pdf', 'application/pdf'), WITH_PDF)).toBe(false)
  })

  it('offers attachments only when a type is allowed and the maximum is above zero', () => {
    expect(canAttachFiles(SHEETS_ONLY)).toBe(true)
    expect(canAttachFiles({ ...SHEETS_ONLY, max_files: 0 })).toBe(false)
    expect(canAttachFiles({ ...SHEETS_ONLY, accepts_attachments: false })).toBe(false)
    expect(canAttachFiles({ ...SHEETS_ONLY, accepted_mimes: [], accepted_extensions: [] })).toBe(false)
  })

  it('reads a limits object without the extension list (configuration not yet extended)', () => {
    const legacy = { accepts_attachments: true, max_files: 2, accepted_mimes: ['application/pdf'] }
    expect(acceptAttribute(legacy)).toBe('application/pdf')
    expect(isAcceptedFile(file('a.pdf', 'application/pdf'), legacy)).toBe(true)
  })
})
