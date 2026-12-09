import { useCallback, useState } from 'react'
import { useQueryClient } from '@tanstack/react-query'
import { OPEN_MODE_MODAL } from '@/features/modules/types'
import { useModuleOpener } from '@/features/modules/use-module-opener'
import { useTreeRecords, type TreeRecord } from '@/features/tree/tree-api'
import type { TreeModule } from '@/features/tree/tree-config'
import type { TreeRow } from '@/features/tree/tree-rows'

const EMPTY_RECORDS: TreeRecord[] = []

/**
 * The popup of a node's records (specs 0445 D-15, 0447): the open node, its
 * records and the record detail, always in the modal so the tree is never
 * left. A save in the detail refreshes the tree and the popup.
 */
export function useTreeNodeDialog(module: TreeModule, parentCategoryId: number | null) {
  const queryClient = useQueryClient()
  const [node, setNode] = useState<TreeRow | null>(null)
  const records = useTreeRecords(module.domain, node?.path ?? null, parentCategoryId)

  const refreshTree = useCallback(() => {
    void queryClient.invalidateQueries({ queryKey: [module.domain, 'tree'] })
  }, [module.domain, queryClient])
  const { openView, sheet } = useModuleOpener(module.domain, { forceMode: OPEN_MODE_MODAL, onSaved: refreshTree })
  const openRecord = useCallback((id: number) => openView({ id, actions: [] }), [openView])

  return {
    node,
    openNode: setNode,
    close: () => setNode(null),
    rows: records.data?.records ?? EMPTY_RECORDS,
    isLoading: records.isPending,
    isError: records.isError,
    openRecord,
    sheet,
  }
}
