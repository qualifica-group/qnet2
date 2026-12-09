import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { requestManagementKeys } from '@/features/request-management/query-keys'
import {
  createReportFilterView,
  deleteReportFilterView,
  fetchReportFilterViews,
  type ReportFilterView,
  type ReportFilterViewInput,
} from '@/features/request-management/report-filter-views-api'
import { useRequestModule } from '@/features/request-management/request-module'

/** The statistics' saved filters (spec 0454), own and shared. */
export function useReportFilterViews() {
  const module = useRequestModule()

  return useQuery<ReportFilterView[]>({
    queryKey: requestManagementKeys.reportFilterViews(module.key),
    queryFn: () => fetchReportFilterViews(module.apiBasePath),
  })
}

/** Save and delete, both refreshing the list on success. */
export function useReportFilterViewMutations() {
  const module = useRequestModule()
  const queryClient = useQueryClient()
  const invalidate = () =>
    queryClient.invalidateQueries({ queryKey: requestManagementKeys.reportFilterViews(module.key) })

  const create = useMutation({
    mutationFn: (input: ReportFilterViewInput) => createReportFilterView(module.apiBasePath, input),
    onSuccess: invalidate,
  })
  const remove = useMutation({
    mutationFn: (id: number) => deleteReportFilterView(module.apiBasePath, id),
    onSuccess: invalidate,
  })

  return { create, remove }
}
