/* eslint-disable react-refresh/only-export-components -- cell renderer module (mirrors `features/table/cell-renderers.tsx`): AG Grid render functions, not route/page components */
/**
 * Fixed `ColDef<PeriodRow>[]` of the period table (spec 0122 D-14): one
 * factory, no backend-driven schema (unlike the generic `DataTable`) — the
 * column set is frozen by the spec (Categoria and the permission-gated Costo
 * added by spec 0460; Task and Orario removed by user request 2026-12-15, the
 * schedule now a tooltip on Durata), so a plain array is the minimal
 * solution; only widths and order are user-adjustable. The title/actions cell renderers live in
 * `time-entry-entry-cells.tsx` (engineering.md §6, 300-line soft limit).
 */

import type { ReactNode } from 'react'
import type { ColDef, ICellRendererParams } from 'ag-grid-community'
import { Tooltip, TooltipContent, TooltipTrigger } from '@/components/ui/tooltip'
import { cn } from '@/lib/utils'
import { Badge } from '@/components/ui/badge'
import { DynamicIcon } from '@/features/custom-fields/dynamic-icon'
import { badgeColorClass } from '@/features/table/cell-renderers'
import { formatCostCents, formatMinutesLabel } from '@/features/time-entries/time-entry-format'
import { EntryActionsCell, EntryTitleCell } from '@/features/time-entries/days/time-entry-entry-cells'
import { rowEntry, type PeriodRow } from '@/features/time-entries/days/time-entry-period-rows'
import type { TaskTypeForSelectItem } from '@/features/task-types/for-select-api'
import type { TimeEntry } from '@/features/time-entries/types'

const EMPTY_VALUE = '—'

/** Drag floor of the narrow Durata/Costo columns: below it their value no longer reads. */
const MIN_COMPACT_COLUMN_WIDTH = 80

function EmptyCell() {
  return <span className="text-muted-foreground">{EMPTY_VALUE}</span>
}

function TruncatedText({ text }: { text: string }) {
  return (
    <Tooltip>
      <TooltipTrigger asChild>
        <span className="block min-w-0 truncate">{text}</span>
      </TooltipTrigger>
      <TooltipContent className="max-w-sm" side="top">
        {text}
      </TooltipContent>
    </Tooltip>
  )
}

/**
 * The duration, with the `HH:MM - HH:MM` schedule as its tooltip when the
 * entry has one (D-6 makes both times optional).
 */
function DurationCell({ entry, scheduleLabel }: { entry: TimeEntry; scheduleLabel: string }) {
  const duration = formatMinutesLabel(entry.minutes)
  const hasSchedule = entry.start_time !== null && entry.end_time !== null

  return (
    <div className="flex h-full items-center tabular-nums">
      {hasSchedule ? (
        <Tooltip>
          <TooltipTrigger asChild>
            <span className="cursor-default underline decoration-muted-foreground/50 decoration-dotted underline-offset-4">
              {duration}
            </span>
          </TooltipTrigger>
          <TooltipContent className="tabular-nums" side="top">
            {`${scheduleLabel}: ${entry.start_time} - ${entry.end_time}`}
          </TooltipContent>
        </Tooltip>
      ) : (
        duration
      )}
    </div>
  )
}

interface BuildTimeEntryColumnsOptions {
  canWrite: boolean
  /** Spec 0460 D-4: the Costo column exists only for the actors that receive `cost_cents`. */
  canViewCost: boolean
  expandedNoteIds: ReadonlySet<number>
  onToggleNote: (entryId: number) => void
  taskTypeOptions: TaskTypeForSelectItem[]
  onEditEntry: (entryId: number) => void
  onChangeType: (entry: TimeEntry, taskTypeId: number) => void
  onRequestDelete: (entry: TimeEntry) => void
  t: (key: string) => string
}

function CategoryCell({ entry }: { entry: TimeEntry }) {
  const category = entry.task_category
  return (
    <div className="flex h-full min-w-0 items-center">
      {category ? (
        <Badge variant="secondary" className={cn('max-w-full gap-1', badgeColorClass(category.color))}>
          <DynamicIcon name={category.icon} className="size-3" />
          <span className="truncate">{category.name}</span>
        </Badge>
      ) : (
        <EmptyCell />
      )}
    </div>
  )
}

function CostCell({ entry, unpricedLabel }: { entry: TimeEntry; unpricedLabel: string }) {
  const cost = entry.cost_cents ?? null
  return (
    <div className="flex h-full items-center justify-end tabular-nums">
      {cost !== null ? (
        formatCostCents(cost)
      ) : (
        <Tooltip>
          <TooltipTrigger asChild>
            <span className="text-muted-foreground">{EMPTY_VALUE}</span>
          </TooltipTrigger>
          <TooltipContent side="top">{unpricedLabel}</TooltipContent>
        </Tooltip>
      )}
    </div>
  )
}

/** A voce's cell renderer; a full-width row (day header, open note) has no cells to fill. */
function withEntry(render: (entry: TimeEntry) => ReactNode) {
  return (params: ICellRendererParams<PeriodRow>) => {
    const entry = rowEntry(params.data)
    return entry ? render(entry) : null
  }
}

/**
 * Columns resize and move like every other grid (D-14, user requests
 * 2026-11-19) but are not sortable or filterable, and the layout is not
 * persisted. Sizes are `initialWidth`/`initialFlex`, not `width`/`flex`: the
 * plain props are re-pushed on every `columnDefs` rebuild and would undo the
 * width the user just dragged (same reason as the shared `DataTable` defaults).
 */
const COLUMN_DEFAULTS: Partial<ColDef<PeriodRow>> = {
  sortable: false,
  filter: false,
  resizable: true,
  suppressHeaderMenuButton: true,
  suppressHeaderFilterButton: true,
}

export function buildTimeEntryColumns({
  canWrite,
  canViewCost,
  expandedNoteIds,
  onToggleNote,
  taskTypeOptions,
  onEditEntry,
  onChangeType,
  onRequestDelete,
  t,
}: BuildTimeEntryColumnsOptions): ColDef<PeriodRow>[] {
  return [
    {
      ...COLUMN_DEFAULTS,
      colId: 'actions',
      headerName: t('timeEntries.table.actions'),
      // Leading column pinned left, like the shared `DataTable` actions column.
      // Fixed and first: the other columns can be neither dropped before it nor dragged over it.
      pinned: 'left',
      lockPosition: 'left',
      suppressMovable: true,
      resizable: false,
      width: 72,
      cellRenderer: withEntry((entry) => (
        <EntryActionsCell
          actionsLabel={t('timeEntries.table.actions')}
          canWrite={canWrite}
          deleteLabel={t('timeEntries.table.delete')}
          openLabel={t('timeEntries.table.open')}
          entry={entry}
          onEditEntry={onEditEntry}
          onRequestDelete={onRequestDelete}
        />
      )),
    },
    {
      ...COLUMN_DEFAULTS,
      colId: 'title',
      headerName: t('timeEntries.table.title'),
      initialFlex: 2,
      minWidth: 220,
      cellRenderer: withEntry((entry) => (
        <EntryTitleCell
          canWrite={canWrite}
          entry={entry}
          isNoteExpanded={expandedNoteIds.has(entry.id)}
          onChangeType={onChangeType}
          onEditEntry={onEditEntry}
          onToggleNote={onToggleNote}
          taskTypeOptions={taskTypeOptions}
        />
      )),
    },
    {
      ...COLUMN_DEFAULTS,
      colId: 'category',
      headerName: t('timeEntries.table.category'),
      initialWidth: 150,
      minWidth: 100,
      cellRenderer: withEntry((entry) => <CategoryCell entry={entry} />),
    },
    {
      ...COLUMN_DEFAULTS,
      colId: 'duration',
      headerName: t('timeEntries.table.duration'),
      initialWidth: 100,
      minWidth: MIN_COMPACT_COLUMN_WIDTH,
      cellRenderer: withEntry((entry) => <DurationCell entry={entry} scheduleLabel={t('timeEntries.table.schedule')} />),
    },
    ...(canViewCost
      ? [
          {
            ...COLUMN_DEFAULTS,
            colId: 'cost',
            headerName: t('timeEntries.table.cost'),
            initialWidth: 110,
            minWidth: MIN_COMPACT_COLUMN_WIDTH,
            cellRenderer: withEntry((entry) => (
              <CostCell entry={entry} unpricedLabel={t('timeEntries.cost.unpriced')} />
            )),
          },
        ]
      : []),
    {
      ...COLUMN_DEFAULTS,
      colId: 'workOrder',
      headerName: t('timeEntries.table.workOrder'),
      initialFlex: 1,
      minWidth: 140,
      cellRenderer: (params: ICellRendererParams<PeriodRow>) => {
        const workOrder = rowEntry(params.data)?.work_order
        return (
          <div className="flex h-full min-w-0 items-center">
            {workOrder ? <TruncatedText text={`${workOrder.code} - ${workOrder.title}`} /> : <EmptyCell />}
          </div>
        )
      },
    },
    {
      ...COLUMN_DEFAULTS,
      colId: 'opportunity',
      headerName: t('timeEntries.table.opportunity'),
      initialFlex: 1,
      minWidth: 140,
      cellRenderer: (params: ICellRendererParams<PeriodRow>) => {
        const opportunity = rowEntry(params.data)?.opportunity
        return (
          <div className="flex h-full min-w-0 items-center">
            {opportunity ? <TruncatedText text={opportunity.name} /> : <EmptyCell />}
          </div>
        )
      },
    },
    {
      ...COLUMN_DEFAULTS,
      colId: 'registry',
      headerName: t('timeEntries.table.registry'),
      initialFlex: 1,
      minWidth: 140,
      cellRenderer: (params: ICellRendererParams<PeriodRow>) => {
        const registry = rowEntry(params.data)?.registry
        return (
          <div className="flex h-full min-w-0 items-center">
            {registry ? <TruncatedText text={registry.name} /> : <EmptyCell />}
          </div>
        )
      },
    },
  ]
}
