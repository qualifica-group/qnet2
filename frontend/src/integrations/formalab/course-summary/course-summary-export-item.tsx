import { useQuery } from '@tanstack/react-query'
import { useTranslation } from 'react-i18next'
import { FileSpreadsheet, Loader2 } from 'lucide-react'
import { DropdownMenuItem } from '@/components/ui/dropdown-menu'
import { useAbilities } from '@/features/auth/use-abilities'
import { fetchCourseSummaryCategories } from '@/integrations/formalab/course-summary/api'
import { useCourseSummaryExport } from '@/integrations/formalab/course-summary/use-course-summary-export'
import { formalabKeys } from '@/integrations/formalab/query-keys'
import type { IntegrationWorkOrderExportItemsProps } from '@/integrations/types'

/** The file carries the commesse costs (spec 0456 D-6); the backend re-authorizes. */
const VIEW_COSTS_PERMISSION = 'work-orders.viewCosts'

/** Linked categories change only from the category settings: no need to refetch them often. */
const TRAINING_CATEGORIES_STALE_MS = 10 * 60 * 1000

/**
 * "Riepilogo corsi formazione" in the Commesse grid's export menu (spec 0456 D-2/D-8): only on the
 * page of a training parent category (a root linked to Formalab).
 */
export function CourseSummaryExportItem({ context, scope }: IntegrationWorkOrderExportItemsProps) {
  const { t } = useTranslation('formalab')
  const { can } = useAbilities()
  const { run, isPending } = useCourseSummaryExport(context, scope)
  const branchId = scope.productCategoryBranchId
  const allowed = branchId !== null && can(VIEW_COSTS_PERMISSION)
  const trainingRoots = useQuery({
    queryKey: formalabKeys.courseSummaryCategories,
    queryFn: fetchCourseSummaryCategories,
    enabled: allowed,
    staleTime: TRAINING_CATEGORIES_STALE_MS,
  })

  if (!allowed || !trainingRoots.data?.includes(branchId)) {
    return null
  }

  return (
    <DropdownMenuItem
      disabled={isPending}
      onSelect={(event) => {
        event.preventDefault()
        run()
      }}
    >
      {isPending ? <Loader2 className="animate-spin" aria-hidden="true" /> : <FileSpreadsheet aria-hidden="true" />}
      {t('courseSummary.action')}
    </DropdownMenuItem>
  )
}
