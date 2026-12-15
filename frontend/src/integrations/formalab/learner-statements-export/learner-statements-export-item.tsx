import { useTranslation } from 'react-i18next'
import { FileSpreadsheet, Loader2 } from 'lucide-react'
import { DropdownMenuItem } from '@/components/ui/dropdown-menu'
import { useLearnerStatementsExport } from '@/integrations/formalab/learner-statements-export/use-learner-statements-export'
import type { IntegrationWorkOrderExportItemsProps } from '@/integrations/types'

/**
 * "Prospetto contabilità discenti" in the Commesse grid's export menu (spec 0460): only with
 * ticked commesse of which at least one has a prospetto; disabled with the reason when the
 * server refuses the selection.
 */
export function LearnerStatementsExportItem({ context }: IntegrationWorkOrderExportItemsProps) {
  const { t } = useTranslation('formalab')
  const { visible, refusal, isPending, run } = useLearnerStatementsExport(context.selection)

  if (!visible) {
    return null
  }

  const item = (
    <DropdownMenuItem
      disabled={isPending || refusal !== null}
      onSelect={(event) => {
        event.preventDefault()
        run()
      }}
    >
      {isPending ? <Loader2 className="animate-spin" aria-hidden="true" /> : <FileSpreadsheet aria-hidden="true" />}
      {t('learnerStatementsExport.action')}
    </DropdownMenuItem>
  )

  // A disabled item swallows pointer events, so its reason sits on a wrapper (as in the bulk actions menu).
  return refusal !== null ? (
    <span title={refusal} className="block">
      {item}
    </span>
  ) : (
    item
  )
}
