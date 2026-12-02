import { useCallback } from 'react'
import { useSearchParams } from 'react-router-dom'

export type ListTreeView = 'list' | 'tree'

/** URL parameter of the active view (specs 0445 D-14, 0447); absent = the list. */
const VIEW_PARAM = 'view'
const TREE_VIEW: ListTreeView = 'tree'

/** The Lista/Albero view of a module page in the URL, so a reload or a shared link keeps it; other parameters stay. */
export function useListTreeView() {
  const [searchParams, setSearchParams] = useSearchParams()
  const view: ListTreeView = searchParams.get(VIEW_PARAM) === TREE_VIEW ? 'tree' : 'list'

  const setView = useCallback(
    (next: ListTreeView) => {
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
