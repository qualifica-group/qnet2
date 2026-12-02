import { useCallback } from 'react'
import { useSearchParams } from 'react-router-dom'

export type WorkOrdersView = 'list' | 'tree'

/** URL parameter of the active view (spec 0445, D-14); absent = the list. */
const VIEW_PARAM = 'view'
const TREE_VIEW: WorkOrdersView = 'tree'

/** The Commesse view in the URL, so a reload or a shared link keeps it; other parameters stay. */
export function useWorkOrdersView() {
  const [searchParams, setSearchParams] = useSearchParams()
  const view: WorkOrdersView = searchParams.get(VIEW_PARAM) === TREE_VIEW ? 'tree' : 'list'

  const setView = useCallback(
    (next: WorkOrdersView) => {
      setSearchParams(
        (current) => {
          const params = new URLSearchParams(current)
          if (next === TREE_VIEW) {
            params.set(VIEW_PARAM, TREE_VIEW)
          } else {
            params.delete(VIEW_PARAM)
          }
          return params
        },
        { replace: true },
      )
    },
    [setSearchParams],
  )

  return { view, setView }
}
