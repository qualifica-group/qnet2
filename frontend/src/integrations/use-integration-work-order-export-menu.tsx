import type { ComponentType, ReactNode } from 'react'
import { useAbilities } from '@/features/auth/use-abilities'
import type { TableExportMenuContext } from '@/features/table/table-view-props'
import { INTEGRATIONS } from '@/integrations'
import type { IntegrationWorkOrderExportItemsProps, WorkOrderExportScope } from '@/integrations/types'
import { useActiveIntegrations } from '@/integrations/use-active-integrations'

/** The permission the Commesse grid's export menu needs (the backend re-authorizes every download). */
const WORK_ORDERS_EXPORT_PERMISSION = 'work-orders.export'

interface ExportItemsContributor {
  key: string
  Items: ComponentType<IntegrationWorkOrderExportItemsProps>
}

/**
 * The Commesse grid's export menu (spec 0456): the generic "Esporta" plus the
 * entries of the ACTIVE integrations, in registry order. Undefined (the grid
 * keeps its plain generic entry) when disabled, without the export permission
 * or with no integration contributing.
 */
export function useIntegrationWorkOrderExportMenu(
  scope: WorkOrderExportScope,
  enabled: boolean,
): ((context: TableExportMenuContext) => ReactNode) | undefined {
  const { active } = useActiveIntegrations()
  const { can } = useAbilities()
  const contributors = INTEGRATIONS.flatMap((integration): ExportItemsContributor[] =>
    integration.WorkOrderExportItems && active.includes(integration.key)
      ? [{ key: integration.key, Items: integration.WorkOrderExportItems }]
      : [],
  )

  if (!enabled || contributors.length === 0 || !can(WORK_ORDERS_EXPORT_PERMISSION)) {
    return undefined
  }

  return (context) => (
    <>
      {context.genericExportItem}
      {contributors.map(({ key, Items }) => (
        <Items key={key} context={context} scope={scope} />
      ))}
    </>
  )
}
