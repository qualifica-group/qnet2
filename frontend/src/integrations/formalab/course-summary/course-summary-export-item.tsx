import { useTranslation } from 'react-i18next'
import { FileSpreadsheet, Loader2 } from 'lucide-react'
import { DropdownMenuItem } from '@/components/ui/dropdown-menu'
import { useAbilities } from '@/features/auth/use-abilities'
import { useCourseSummaryExport } from '@/integrations/formalab/course-summary/use-course-summary-export'
import type { IntegrationWorkOrderExportItemsProps } from '@/integrations/types'

/** The file carries the commesse costs (spec 0456 D-6); the backend re-authorizes. */
const VIEW_COSTS_PERMISSION = 'work-orders.viewCosts'

/** "Riepilogo corsi formazione" in the Commesse grid's export menu (spec 0456 D-2). */
export function CourseSummaryExportItem({ context, scope }: IntegrationWorkOrderExportItemsProps) {
  const { t } = useTranslation('formalab')
  const { can } = useAbilities()
  const { run, isPending } = useCourseSummaryExport(context, scope)

  if (!can(VIEW_COSTS_PERMISSION)) {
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
