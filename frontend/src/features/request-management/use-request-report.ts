import { useCallback } from 'react'
import { createRequestManagementReport, type CreateRequestReportPayload } from '@/features/request-management/report-api'
import { useRequestModule } from '@/features/request-management/request-module'
import { useStartExport } from '@/features/exports/use-start-export'

/**
 * Starts the statistics report of the module (spec 0106 D-8, spec 0465 D-7): the file is
 * downloaded at once when small, otherwise it continues in the background and lands in "I miei
 * export". Refusals (403, 422) are shown as a toast by `useStartExport`.
 */
export function useRequestReport() {
  const module = useRequestModule()
  const { start, isStarting } = useStartExport()

  const create = useCallback(
    (payload: CreateRequestReportPayload) =>
      start(() => createRequestManagementReport(module.apiBasePath, payload)),
    [start, module.apiBasePath],
  )

  return { create, isCreating: isStarting }
}
