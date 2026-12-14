/* eslint-disable react-refresh/only-export-components -- cell renderer module (mirrors `features/table/cell-renderers.tsx`): AG Grid render functions, not route/page components */
/**
 * Fixed `ColDef<TimeEntry>[]` of the day entries table (spec 0122 D-14): one
 * factory, no backend-driven schema (unlike the generic `DataTable`) — the
 * column set is frozen by the spec (Categoria and the permission-gated Costo
 * added by spec 0460), so a plain array is the minimal
 * solution; only widths and order are user-adjustable. The title/actions cell renderers live in
 * `time-entry-entry-cells.tsx` (engineering.md §6, 300-line soft limit).
 */

import { Link } from 'react-router-dom'
import type { ColDef, ICellRendererParams } from 'ag-grid-community'
import { Tooltip, TooltipContent, TooltipTrigger } from '@/components/ui/tooltip'
import { cn } from '@/lib/utils'
import { Badge } from '@/components/ui/badge'
import { DynamicIcon } from '@/features/custom-fields/dynamic-icon'
import { badgeColorClass } from '@/features/table/cell-renderers'
import { formatCostCents, formatMinutesLabel } from '@/features/time-entries/time-entry-format'
import { EntryActionsCell, EntryTitleCell } from '@/features/time-entries/days/time-entry-entry-cells'
import type { DayEntryRow } from '@/features/time-entries/days/time-entry-note-rows'
import type { TaskTypeForSelectItem } from '@/features/task-types/for-select-api'
import type { TimeEntry } from '@/features/time-entries/types'

const EMPTY_VALUE = '—'

/** Drag floor of the narrow Durata/Orario columns: below it their value no longer reads. */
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

/** `HH:MM - HH:MM` (D-14); em dash when the entry carries no schedule (D-6 makes both optional). */
function formatScheduleLabel(entry: TimeEntry): string {
  return entry.start_time && entry.end_time ? `${entry.start_time} - ${entry.end_time}` : EMPTY_VALUE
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

/**
 * Columns resize and move like every other grid (D-14, user requests
 * 2026-11-19) but are not sortable or filterable, and the layout is not
 * persisted. Sizes are `initialWidth`/`initialFlex`, not `width`/`flex`: the
 * plain props are re-pushed on every `columnDefs` rebuild and would undo the
 * width the user just dragged (same reason as the shared `DataTable` defaults).
 */
const COLUMN_DEFAULTS: Partial<ColDef<DayEntryRow>> = {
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
}: BuildTimeEntryColumnsOptions): ColDef<DayEntryRow>[] {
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
      cellRenderer: (params: ICellRendererParams<DayEntryRow>) =>
        params.data ? (
          <EntryActionsCell
            actionsLabel={t('timeEntries.table.actions')}
            canWrite={canWrite}
            deleteLabel={t('timeEntries.table.delete')}
            openLabel={t('timeEntries.table.open')}
            entry={params.data.entry}
            onEditEntry={onEditEntry}
            onRequestDelete={onRequestDelete}
          />
        ) : null,
    },
    {
      ...COLUMN_DEFAULTS,
      colId: 'title',
      headerName: t('timeEntries.table.title'),
      initialFlex: 2,
      minWidth: 220,
      cellRenderer: (params: ICellRendererParams<DayEntryRow>) =>
        params.data ? (
          <EntryTitleCell
            canWrite={canWrite}
            entry={params.data.entry}
            isNoteExpanded={expandedNoteIds.has(params.data.entry.id)}
            onChangeType={onChangeType}
            onEditEntry={onEditEntry}
            onToggleNote={onToggleNote}
            taskTypeOptions={taskTypeOptions}
          />
        ) : null,
    },
    {
      ...COLUMN_DEFAULTS,
      colId: 'category',
      headerName: t('timeEntries.table.category'),
      initialWidth: 150,
      minWidth: 100,
      cellRenderer: (params: ICellRendererParams<DayEntryRow>) =>
        params.data ? <CategoryCell entry={params.data.entry} /> : null,
    },
    {
      ...COLUMN_DEFAULTS,
      colId: 'duration',
      headerName: t('timeEntries.table.duration'),
      initialWidth: 100,
      minWidth: MIN_COMPACT_COLUMN_WIDTH,
      cellRenderer: (params: ICellRendererParams<DayEntryRow>) =>
        params.data ? (
          <div className="flex h-full items-center tabular-nums">
            {formatMinutesLabel(params.data.entry.minutes)}
          </div>
        ) : null,
    },
    {
      ...COLUMN_DEFAULTS,
      colId: 'schedule',
      headerName: t('timeEntries.table.schedule'),
      initialWidth: 130,
      minWidth: MIN_COMPACT_COLUMN_WIDTH,
      cellRenderer: (params: ICellRendererParams<DayEntryRow>) =>
        params.data ? (
          <div className="flex h-full items-center tabular-nums text-muted-foreground">
            {formatScheduleLabel(params.data.entry)}
          </div>
        ) : null,
    },
    ...(canViewCost
      ? [
          {
            ...COLUMN_DEFAULTS,
            colId: 'cost',
            headerName: t('timeEntries.table.cost'),
            initialWidth: 110,
            minWidth: MIN_COMPACT_COLUMN_WIDTH,
            cellRenderer: (params: ICellRendererParams<DayEntryRow>) =>
              params.data ? (
                <CostCell entry={params.data.entry} unpricedLabel={t('timeEntries.cost.unpriced')} />
              ) : null,
          },
        ]
      : []),
    {
      ...COLUMN_DEFAULTS,
      colId: 'task',
      headerName: t('timeEntries.table.task'),
      initialFlex: 1,
      minWidth: 140,
      cellRenderer: (params: ICellRendererParams<DayEntryRow>) => {
        const task = params.data?.entry.task
        if (!task) {
          return (
            <div className="flex h-full items-center">
              <EmptyCell />
            </div>
          )
        }
        return (
          <div className="flex h-full min-w-0 items-center">
            <Tooltip>
              <TooltipTrigger asChild>
                <Link className="block min-w-0 truncate text-primary hover:underline" to={`/tasks/${task.id}`}>
                  {task.title}
                </Link>
              </TooltipTrigger>
              <TooltipContent className="max-w-sm" side="top">
                {task.title}
              </TooltipContent>
            </Tooltip>
          </div>
        )
      },
    },
    {
      ...COLUMN_DEFAULTS,
      colId: 'workOrder',
      headerName: t('timeEntries.table.workOrder'),
      initialFlex: 1,
      minWidth: 140,
      cellRenderer: (params: ICellRendererParams<DayEntryRow>) => {
        const workOrder = params.data?.entry.work_order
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
      cellRenderer: (params: ICellRendererParams<DayEntryRow>) => {
        const opportunity = params.data?.entry.opportunity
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
      cellRenderer: (params: ICellRendererParams<DayEntryRow>) => {
        const registry = params.data?.entry.registry
        return (
          <div className="flex h-full min-w-0 items-center">
            {registry ? <TruncatedText text={registry.name} /> : <EmptyCell />}
          </div>
        )
      },
    },
  ]
}
