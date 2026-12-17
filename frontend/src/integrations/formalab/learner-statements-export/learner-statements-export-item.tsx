import { useTranslation } from 'react-i18next'
import { FileSpreadsheet, Loader2 } from 'lucide-react'
import { DropdownMenuItem } from '@/components/ui/dropdown-menu'
import { useLearnerStatementsExport } from '@/integrations/formalab/learner-statements-export/use-learner-statements-export'
import type { IntegrationWorkOrderExportItemsProps } from '@/integrations/types'

/**
 * "Prospetto contabilità discenti" in the Commesse grid's export menu (spec 0460): only with
 * ticked commesse of which at least one has a prospetto.
 */
export function LearnerStatementsExportItem({ context }: IntegrationWorkOrderExportItemsProps) {
  const { t } = useTranslation('formalab')
  const { visible, isPending, run } = useLearnerStatementsExport(context.selection)

  if (!visible) {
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
      {t('learnerStatementsExport.action')}
    </DropdownMenuItem>
  )
}
