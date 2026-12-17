import { apiClient } from '@/api/client'
import type { ApiResponse } from '@/api/types'
import type { ExportRun } from '@/features/exports/types'
import type { ExportRunSource } from '@/features/exports/use-export'
import { saveBlob } from '@/lib/download'

const EXPORT_RUNS_BASE = '/integrations/formalab/work-orders/exports'

/** `{ export_run }`: the answer of a start and of a status read. */
export type ExportRunResponse = ApiResponse<{ export_run: ExportRun }>

/**
 * The Formalab workbooks written in the background (learners' statements, course summary): read
 * and downloaded through their own endpoints, followed in the table's export sheet.
 */
export const formalabExportSource: ExportRunSource = {
  key: 'formalab-work-orders',
  getRun: async (exportRunId) => {
    const { data } = await apiClient.get<ExportRunResponse>(`${EXPORT_RUNS_BASE}/${exportRunId}`)
    return data.data.export_run
  },
  download: async (exportRun) => {
    const response = await apiClient.get<Blob>(`${EXPORT_RUNS_BASE}/${exportRun.id}/download`, { responseType: 'blob' })
    saveBlob(response.data, exportRun.original_filename)
  },
}
