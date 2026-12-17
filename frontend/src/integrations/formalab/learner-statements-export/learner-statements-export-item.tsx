import { useTranslation } from 'react-i18next'
import { FileSpreadsheet, Loader2 } from 'lucide-react'
import { DropdownMenuItem } from '@/components/ui/dropdown-menu'
import { useStartExport } from '@/features/exports/use-start-export'
import { useLearnerStatementsExport } from '@/integrations/formalab/learner-statements-export/use-learner-statements-export'
import type { IntegrationWorkOrderExportItemsProps } from '@/integrations/types'

/**
 * "Prospetto contabilità discenti" in the Commesse grid's export menu (spec 0460): only with
 * ticked commesse of which at least one has a prospetto. While a large selection loads or the
 * server checks it, the entry is already there, disabled with a spinner.
 */
export function LearnerStatementsExportItem({ context }: IntegrationWorkOrderExportItemsProps) {
  const { t } = useTranslation('formalab')
  const { visible, isChecking, begin } = useLearnerStatementsExport(context.selection)

  const { start } = useStartExport()

  if (!visible) {
    return null
  }

  return (
    <DropdownMenuItem
      disabled={isChecking}
      onSelect={() => start(begin)}
    >
      {isChecking ? <Loader2 className="animate-spin" aria-hidden="true" /> : <FileSpreadsheet aria-hidden="true" />}
      {isChecking ? t('learnerStatementsExport.checking') : t('learnerStatementsExport.action')}
    </DropdownMenuItem>
  )
}
