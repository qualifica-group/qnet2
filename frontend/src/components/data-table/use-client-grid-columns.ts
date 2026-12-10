import { useCallback, useMemo } from 'react'
import type { ColumnEventType, ColumnMovedEvent, ColumnVisibleEvent, GridState } from 'ag-grid-community'
import type { TableConfig } from '@/features/table/types'
import { useTableConfig } from '@/features/table/use-table-config'
import { toColumnPreferences, useSaveTablePreferences } from '@/features/table/use-table-preferences'

// Only a person's own change is a choice: these grids also hide columns from their data (new column definitions).
const PERSON_SOURCES: ReadonlySet<ColumnEventType> = new Set([
  'toolPanelUi',
  'toolPanelDragAndDrop',
  'columnMenu',
  'contextMenu',
  'uiColumnMoved',
  'uiColumnDragged',
])

/** The grid state that replays a person's saved order and visibility; the grid keeps its defaults when nothing is saved. */
function gridStateFromConfig(config: TableConfig | undefined): GridState | undefined {
  if (!config?.customized) {
    return undefined
  }
  return {
    columnOrder: { orderedColIds: config.columns.map((column) => column.id) },
    columnVisibility: { hiddenColIds: config.columns.filter((column) => !column.visible).map((column) => column.id) },
  }
}

/**
 * The per-person column choice of a client-side grid, kept by the same endpoints as the shared table
 * (`tables/{domain}/preferences`, see `useSaveTablePreferences`): read from the domain's config, saved on each change.
 * Widths are not kept: these grids size their own columns.
 */
export function useClientGridColumns<T>(domain: string) {
  const config = useTableConfig(domain)
  const { mutate } = useSaveTablePreferences(domain)
  const knownColumnIds = useMemo(() => new Set(config.data?.columns.map((column) => column.id)), [config.data])
  // Read once, at grid creation: the grid owns the layout afterwards.
  const initialState = useMemo(() => gridStateFromConfig(config.data), [config.data])

  const saveColumns = useCallback(
    (event: ColumnVisibleEvent<T> | ColumnMovedEvent<T>) => {
      if (knownColumnIds.size === 0 || !PERSON_SOURCES.has(event.source) || (event.type === 'columnMoved' && !event.finished)) {
        return
      }
      const state = event.api.getColumnState().map(({ colId, hide }) => ({ colId, hide }))
      mutate(toColumnPreferences(state, knownColumnIds))
    },
    [knownColumnIds, mutate],
  )

  return { loading: config.isPending, initialState, saveColumns }
}
