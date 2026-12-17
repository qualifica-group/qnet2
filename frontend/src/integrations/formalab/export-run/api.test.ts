import { beforeEach, describe, expect, it, vi } from 'vitest'
import { apiClient } from '@/api/client'
import type { ExportRun } from '@/features/exports/types'
import { formalabExportSource } from '@/integrations/formalab/export-run/api'
import { saveBlob } from '@/lib/download'

/** The Formalab workbooks followed in the table's export sheet (user request 2026-12-17). */

vi.mock('@/api/client', () => ({ apiClient: { get: vi.fn() } }))
vi.mock('@/lib/download', () => ({ saveBlob: vi.fn() }))

const getMock = vi.mocked(apiClient.get)

const RUN: ExportRun = {
  id: 41,
  resource: 'formalab-course-summary',
  status: 'completed',
  format: 'xlsx',
  original_filename: 'Riepilogo Corsi Formazione 2026-12-17.xlsx',
  row_count: 3,
  has_file: true,
  created_at: '2026-12-17T10:00:00Z',
}

beforeEach(() => {
  getMock.mockReset()
  vi.mocked(saveBlob).mockReset()
})

describe('formalabExportSource', () => {
  it('reads a run from the Formalab endpoint', async () => {
    getMock.mockResolvedValue({ data: { success: true, data: { export_run: RUN } } })

    await expect(formalabExportSource.getRun(41)).resolves.toEqual(RUN)
    expect(getMock).toHaveBeenCalledWith('/integrations/formalab/work-orders/exports/41')
  })

  it('saves the file under the name the server gave the run', async () => {
    const file = new Blob(['xlsx'])
    getMock.mockResolvedValue({ data: file })

    await formalabExportSource.download(RUN)

    expect(getMock).toHaveBeenCalledWith('/integrations/formalab/work-orders/exports/41/download', { responseType: 'blob' })
    expect(saveBlob).toHaveBeenCalledWith(file, 'Riepilogo Corsi Formazione 2026-12-17.xlsx')
  })
})
