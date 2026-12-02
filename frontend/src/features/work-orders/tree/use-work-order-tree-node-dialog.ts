import { useCallback, useMemo, useState } from 'react'
import { useQueryClient } from '@tanstack/react-query'
import { OPEN_MODE_MODAL } from '@/features/modules/types'
import { useModuleOpener } from '@/features/modules/use-module-opener'
import { WORK_ORDERS_DOMAIN } from '@/features/work-orders/api'
import { useWorkOrderTreeMembers, type WorkOrderTreeMember } from '@/features/work-orders/tree/work-order-tree-api'
import type { WorkOrderTreeRow } from '@/features/work-orders/tree/work-order-tree-rows'

const CENTS_PER_EURO = 100
const EMPTY_MEMBERS: WorkOrderTreeMemberRow[] = []

/** A commessa of the popup with its amounts in euros. */
export interface WorkOrderTreeMemberRow extends Omit<WorkOrderTreeMember, 'revenue_cents' | 'mol_cents' | 'collected_cents'> {
  revenue: number | null
  mol: number | null
  collected: number | null
}

function toEuros(cents: number | null): number | null {
  return cents === null ? null : cents / CENTS_PER_EURO
}

/**
 * The popup of a node's commesse (spec 0445, D-15): the open node, its commesse
 * and the commessa detail, always in the modal so the tree is never left. A
 * save in the detail refreshes the tree and the popup.
 */
export function useWorkOrderTreeNodeDialog(parentCategoryId: number | null) {
  const queryClient = useQueryClient()
  const [node, setNode] = useState<WorkOrderTreeRow | null>(null)
  const members = useWorkOrderTreeMembers(node?.path ?? null, parentCategoryId)

  const refreshTree = useCallback(() => {
    void queryClient.invalidateQueries({ queryKey: [WORK_ORDERS_DOMAIN, 'tree'] })
  }, [queryClient])
  const { openView, sheet } = useModuleOpener(WORK_ORDERS_DOMAIN, { forceMode: OPEN_MODE_MODAL, onSaved: refreshTree })
  const openWorkOrder = useCallback((id: number) => openView({ id, actions: [] }), [openView])

  const data = members.data
  const rows = useMemo<WorkOrderTreeMemberRow[]>(
    () =>
      data
        ? data.work_orders.map(({ revenue_cents, mol_cents, collected_cents, ...member }) => ({
            ...member,
            revenue: toEuros(revenue_cents),
            mol: toEuros(mol_cents),
            collected: toEuros(collected_cents),
          }))
        : EMPTY_MEMBERS,
    [data],
  )

  return {
    node,
    openNode: setNode,
    close: () => setNode(null),
    rows,
    amountsVisible: data?.amounts_visible ?? false,
    isLoading: members.isPending,
    isError: members.isError,
    openWorkOrder,
    sheet,
  }
}
