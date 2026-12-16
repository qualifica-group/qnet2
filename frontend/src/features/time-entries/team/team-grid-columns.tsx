/* eslint-disable react-refresh/only-export-components -- cell renderer module (mirrors `days/time-entry-entries-columns.tsx`): AG Grid render functions, not route/page components */
/**
 * Fixed columns of the team table (user request 2026-12-15), the same
 * conventions as the personal view's period table: resizable and movable,
 * neither sortable nor filterable, sizes as `initialWidth`/`initialFlex` so a
 * rebuild keeps what the user dragged. The person column is AG Grid's tree
 * column (`autoGroupColumnDef`), built here too. Figures are those of spec 0460
 * D-6; the notes to complete stand out with a badge, never color alone.
 */

import type { ReactNode } from 'react'
import type { ColDef } from 'ag-grid-community'
import type { CustomCellRendererProps } from 'ag-grid-react'
import { ChevronRight, Crown } from 'lucide-react'
import { Badge } from '@/components/ui/badge'
import { Button } from '@/components/ui/button'
import { Tooltip, TooltipContent, TooltipTrigger } from '@/components/ui/tooltip'
import { UserAvatar } from '@/components/user-avatar'
import { cn } from '@/lib/utils'
import { teamCoverageBadgeClass } from '@/features/time-entries/time-entry-constants'
import { formatMinutesLabel } from '@/features/time-entries/time-entry-format'
import type { TeamGridRow } from '@/features/time-entries/team/team-grid-rows'

const EMPTY_VALUE = '—'
const MISSING_NOTES_BADGE_CLASS = 'border-amber-500/50 bg-amber-500/10 text-foreground'
const OPEN_COLUMN_WIDTH = 44
const FIGURE_COLUMN_MIN_WIDTH = 64

/** What the cells reach through the grid `context`. */
export interface TeamGridContext {
  currentUserId: number
  onSelectMember: (row: TeamGridRow) => void
  openMemberLabel: (name: string) => string
  thisIsYouLabel: string
}

type TeamCellProps = CustomCellRendererProps<TeamGridRow, unknown, TeamGridContext>

const COLUMN_DEFAULTS: Partial<ColDef<TeamGridRow>> = {
  sortable: false,
  filter: false,
  resizable: true,
  suppressHeaderMenuButton: true,
  suppressHeaderFilterButton: true,
}

function CellText({ text, className }: { text: string; className?: string }) {
  if (!text) {
    return <span className="text-muted-foreground">{EMPTY_VALUE}</span>
  }
  return (
    <Tooltip>
      <TooltipTrigger asChild>
        <span className={cn('block min-w-0 truncate', className)}>{text}</span>
      </TooltipTrigger>
      <TooltipContent className="max-w-sm" side="top">
        {text}
      </TooltipContent>
    </Tooltip>
  )
}

/** Inner renderer of the tree column: avatar and name, inside AG Grid's expand chevron and indent. */
export function TeamMemberCell({ data, context }: TeamCellProps) {
  if (!data) {
    return null
  }
  const isCurrentUser = data.member.user.id === context.currentUserId
  return (
    <span className="flex min-w-0 items-center gap-2" title={isCurrentUser ? context.thisIsYouLabel : undefined}>
      <UserAvatar name={data.member.user.name} src={data.member.user.avatar_url} size="sm" className="shrink-0" />
      <span className="truncate font-medium text-foreground">{data.member.user.name}</span>
    </span>
  )
}

function BusinessFunctionsCell({ data }: { data: TeamGridRow }) {
  const { business_functions: businessFunctions } = data.member
  if (businessFunctions.length === 0) {
    return <span className="text-muted-foreground">{EMPTY_VALUE}</span>
  }
  return (
    <span
      className="flex min-w-0 items-center gap-1 truncate"
      title={businessFunctions.map((businessFunction) => businessFunction.name).join(', ')}
    >
      {businessFunctions.map((businessFunction, index) => (
        <span key={businessFunction.id} className="inline-flex shrink-0 items-center gap-0.5">
          {index > 0 ? <span className="text-muted-foreground/60">·</span> : null}
          {businessFunction.is_manager ? <Crown className="size-3 shrink-0 text-amber-500" aria-hidden="true" /> : null}
          <span className="truncate">{businessFunction.name}</span>
        </span>
      ))}
    </span>
  )
}

function OpenMemberCell({ data, context }: TeamCellProps) {
  if (!data || data.member.user.id === context.currentUserId) {
    return null
  }
  const label = context.openMemberLabel(data.member.user.name)
  return (
    <Button
      type="button"
      variant="ghost"
      size="icon-xs"
      aria-label={label}
      title={label}
      onClick={() => context.onSelectMember(data)}
    >
      <ChevronRight />
    </Button>
  )
}

/** A cell centered vertically on the row, like every cell of the period table. */
function cell(render: (row: TeamGridRow) => ReactNode, align: 'start' | 'end' = 'start') {
  return ({ data }: TeamCellProps) =>
    data ? (
      <div className={cn('flex h-full min-w-0 items-center', align === 'end' && 'justify-end tabular-nums')}>
        {render(data)}
      </div>
    ) : null
}

interface FigureColumn {
  colId: string
  /** Short header, so the figures fit beside the text columns; the full meaning is its tooltip. */
  headerName: string
  headerTooltip: string
  width: number
  render: (row: TeamGridRow) => ReactNode
}

function figureColumn({ colId, headerName, headerTooltip, width, render }: FigureColumn): ColDef<TeamGridRow> {
  return {
    ...COLUMN_DEFAULTS,
    colId,
    headerName,
    headerTooltip,
    initialWidth: width,
    minWidth: FIGURE_COLUMN_MIN_WIDTH,
    cellRenderer: cell(render, 'end'),
  }
}

export function formatWorkOrderEntries(row: TeamGridRow): string {
  const { work_order_entry_count: count, work_order_entry_percentage: percentage } = row.member.activity
  return percentage === null ? String(count) : `${count} (${percentage}%)`
}

export function buildTeamAutoGroupColumn(t: (key: string) => string): ColDef<TeamGridRow> {
  return {
    ...COLUMN_DEFAULTS,
    headerName: t('timeEntries.team.columns.member'),
    initialFlex: 2,
    minWidth: 180,
    valueGetter: ({ data }) => data?.member.user.name ?? '',
    cellRendererParams: { suppressCount: true, innerRenderer: TeamMemberCell },
  }
}

export function buildTeamColumns(t: (key: string) => string): ColDef<TeamGridRow>[] {
  return [
    {
      ...COLUMN_DEFAULTS,
      colId: 'businessFunctions',
      headerName: t('timeEntries.team.jobFunction'),
      initialFlex: 1,
      minWidth: 100,
      cellRenderer: cell((row) => <BusinessFunctionsCell data={row} />),
    },
    {
      ...COLUMN_DEFAULTS,
      colId: 'jobRoles',
      headerName: t('timeEntries.team.jobRoles'),
      initialFlex: 1,
      minWidth: 100,
      cellRenderer: cell((row) => <CellText text={row.member.job_roles.join(', ')} />),
    },
    {
      ...COLUMN_DEFAULTS,
      colId: 'operationalSite',
      headerName: t('timeEntries.team.operatingSite'),
      initialWidth: 110,
      minWidth: 80,
      cellRenderer: cell((row) => <CellText text={row.member.operational_site?.label ?? ''} />),
    },
    figureColumn({
      colId: 'coverage',
      headerName: t('timeEntries.pulse.coverage'),
      headerTooltip: t('timeEntries.pulse.coverage'),
      width: 90,
      render: (row) => (
        <Badge variant="secondary" className={cn('tabular-nums', teamCoverageBadgeClass(row.member.coverage.percentage))}>
          {`${row.member.coverage.percentage}%`}
        </Badge>
      ),
    }),
    figureColumn({
      colId: 'tracked',
      headerName: t('timeEntries.team.columns.tracked'),
      headerTooltip: t('timeEntries.team.columns.trackedHint'),
      width: 75,
      render: (row) => formatMinutesLabel(row.member.activity.tracked_minutes),
    }),
    figureColumn({
      colId: 'trackedDays',
      headerName: t('timeEntries.team.columns.trackedDays'),
      headerTooltip: t('timeEntries.team.columns.trackedDaysHint'),
      width: 75,
      render: (row) => row.member.activity.tracked_days,
    }),
    figureColumn({
      colId: 'entries',
      headerName: t('timeEntries.team.columns.entries'),
      headerTooltip: t('timeEntries.team.columns.entriesHint'),
      width: 75,
      render: (row) => row.member.activity.entry_count,
    }),
    figureColumn({
      colId: 'withWorkOrder',
      headerName: t('timeEntries.team.columns.withWorkOrder'),
      headerTooltip: t('timeEntries.team.columns.withWorkOrderHint'),
      width: 100,
      render: formatWorkOrderEntries,
    }),
    figureColumn({
      colId: 'missingNotes',
      headerName: t('timeEntries.team.columns.missingNotes'),
      headerTooltip: t('timeEntries.team.columns.missingNotesHint'),
      width: 80,
      render: (row) => {
        const count = row.member.activity.missing_note_count
        return count > 0 ? (
          <Badge variant="outline" className={MISSING_NOTES_BADGE_CLASS}>
            {count}
          </Badge>
        ) : (
          count
        )
      },
    }),
    {
      ...COLUMN_DEFAULTS,
      colId: 'open',
      headerName: '',
      pinned: 'right',
      lockPosition: 'right',
      suppressMovable: true,
      resizable: false,
      width: OPEN_COLUMN_WIDTH,
      cellRenderer: (params: TeamCellProps) => (
        <div className="flex h-full items-center justify-center">
          <OpenMemberCell {...params} />
        </div>
      ),
    },
  ]
}
