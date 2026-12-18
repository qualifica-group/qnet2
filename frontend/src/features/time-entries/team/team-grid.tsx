/**
 * The team table (user request 2026-12-15): the team and full-structure views
 * drawn like the personal view's period table, on AG Grid tree data so the
 * manager/subordinate hierarchy stays (expand chevron and indent in the person
 * column, every branch open on load). A click on a row, or its trailing open
 * button, opens that member's segnatempo; the actor's own row stays inert.
 * The grid fills what is left of the screen and scrolls inside its frame.
 */

import { useMemo } from 'react'
import { useTranslation } from 'react-i18next'
import { AgGridReact } from 'ag-grid-react'
import type { GetDataPath, GridApi, RowClassRules, RowClickedEvent } from 'ag-grid-community'
import { AG_GRID_LOCALE_EN, AG_GRID_LOCALE_IT } from '@ag-grid-community/locale'
import { setupAgGrid } from '@/components/data-table/ag-grid-setup'
import { buildDataTableTheme } from '@/components/data-table/data-table-theme'
import { useUiScale } from '@/features/appearance/ui-scale-context'
import { useViewportTableHeight } from '@/features/table/use-viewport-table-height'
import {
  buildTeamAutoGroupColumn,
  buildTeamColumns,
  type TeamGridContext,
} from '@/features/time-entries/team/team-grid-columns'
import type { TeamGridRow } from '@/features/time-entries/team/team-grid-rows'
import type { TeamPulseMember } from '@/features/time-entries/types'

setupAgGrid()

/** Same framed surface as the personal view's period table. */
export const TEAM_GRID_FRAME_CLASS = 'min-h-0 w-full overflow-hidden rounded-xl border border-border bg-card shadow-sm'

/** Every branch open on load, as the former tree. */
const EXPAND_ALL_LEVELS = -1

/** A click on these is the row's own control (open button, expand chevron), not a click on the row. */
const ROW_CONTROL_SELECTOR = 'button, .ag-group-expanded, .ag-group-contracted'

const getDataPath: GetDataPath<TeamGridRow> = (row) => row.path

interface TeamGridProps {
  rows: TeamGridRow[]
  currentUserId: number
  onSelectMember: (member: TeamPulseMember) => void
  /** While searching every branch stays open, so the matches are visible. */
  forceExpanded: boolean
  onGridApi: (api: GridApi<TeamGridRow>) => void
}

export function TeamGrid({ rows, currentUserId, onSelectMember, forceExpanded, onGridApi }: TeamGridProps) {
  const { t, i18n } = useTranslation()
  const { factor } = useUiScale()
  const { containerRef, height } = useViewportTableHeight({ enabled: true })

  const theme = useMemo(() => buildDataTableTheme(factor), [factor])
  const localeText = useMemo(() => (i18n.language.startsWith('it') ? AG_GRID_LOCALE_IT : AG_GRID_LOCALE_EN), [i18n.language])
  const columnDefs = useMemo(() => buildTeamColumns(t), [t])
  const autoGroupColumnDef = useMemo(() => buildTeamAutoGroupColumn(t), [t])
  const context = useMemo<TeamGridContext>(
    () => ({
      currentUserId,
      onSelectMember: (row) => onSelectMember(row.member),
      openMemberLabel: (name) => t('timeEntries.team.openMember', { name }),
      thisIsYouLabel: t('timeEntries.team.thisIsYou'),
    }),
    [currentUserId, onSelectMember, t],
  )
  const rowClassRules = useMemo<RowClassRules<TeamGridRow>>(
    () => ({
      'cursor-pointer': ({ data }) => Boolean(data) && data?.member.user.id !== currentUserId,
      'opacity-60': ({ data }) => data?.member.user.id === currentUserId,
    }),
    [currentUserId],
  )

  const handleRowClicked = ({ data, event }: RowClickedEvent<TeamGridRow>) => {
    const target = event?.target
    if (!data || data.member.user.id === currentUserId) {
      return
    }
    if (target instanceof Element && target.closest(ROW_CONTROL_SELECTOR)) {
      return
    }
    onSelectMember(data.member)
  }

  return (
    <div ref={containerRef} className={TEAM_GRID_FRAME_CLASS} style={height === null ? undefined : { height }}>
      <AgGridReact<TeamGridRow>
        treeData
        getDataPath={getDataPath}
        getRowId={({ data }) => data.key}
        rowData={rows}
        columnDefs={columnDefs}
        autoGroupColumnDef={autoGroupColumnDef}
        groupDefaultExpanded={EXPAND_ALL_LEVELS}
        context={context}
        rowClassRules={rowClassRules}
        onRowClicked={handleRowClicked}
        onRowDataUpdated={forceExpanded ? (event) => event.api.expandAll() : undefined}
        onGridReady={(event) => onGridApi(event.api)}
        localeText={localeText}
        // Keep a dragged column order across a `columnDefs` rebuild (language change), as the period table does.
        maintainColumnOrder
        suppressCellFocus
        suppressContextMenu
        theme={theme}
      />
    </div>
  )
}
