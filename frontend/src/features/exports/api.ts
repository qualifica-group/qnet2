import { apiClient } from '@/api/client'
import type { ApiResponse } from '@/api/types'
import { saveBlob } from '@/lib/download'
import type {
  CreateExportPayload,
  ExportRun,
  ExportRunDetail,
  ExportRunsSummary,
} from '@/features/exports/types'

/**
 * Starts a table export (`POST /exports/{domain}`). The payload mirrors the
 * grid's current state exactly (columns, sort, filters, search) — the frontend
 * never recomputes export logic, it only reports state. The run comes back
 * `completed` (sync) or `processing` (queued).
 */
export async function createExport(
  domain: string,
  payload: CreateExportPayload,
): Promise<ExportRun> {
  const { data } = await apiClient.post<ApiResponse<ExportRunDetail>>(`/exports/${domain}`, payload)
  return data.data.export_run
}

/** Reads one run of the actor (`GET /exports/runs/{id}`). */
export async function fetchExportRun(exportRunId: number): Promise<ExportRun> {
  const { data } = await apiClient.get<ApiResponse<ExportRunDetail>>(`/exports/runs/${exportRunId}`)
  return data.data.export_run
}

/** Downloads the file of a completed run (`GET /exports/runs/{id}/download`). */
export async function downloadExportRun(exportRun: Pick<ExportRun, 'id' | 'original_filename'>): Promise<void> {
  const response = await apiClient.get<Blob>(`/exports/runs/${exportRun.id}/download`, {
    responseType: 'blob',
  })
  saveBlob(response.data, exportRun.original_filename)
}

/** Counters of the actor's runs (`GET /exports/runs/summary`). */
export async function fetchExportRunsSummary(): Promise<ExportRunsSummary> {
  const { data } = await apiClient.get<ApiResponse<ExportRunsSummary>>('/exports/runs/summary')
  return data.data
}

/** Deletes one run and its file (`DELETE /exports/runs/{id}`). */
export async function deleteExportRun(exportRunId: number): Promise<void> {
  await apiClient.delete(`/exports/runs/${exportRunId}`)
}

/** Deletes every run already downloaded (`DELETE /exports/runs/downloaded`); returns how many. */
export async function deleteDownloadedExportRuns(): Promise<number> {
  const { data } = await apiClient.delete<ApiResponse<{ deleted: number }>>('/exports/runs/downloaded')
  return data.data.deleted
}
