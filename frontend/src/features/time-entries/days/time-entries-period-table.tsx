/**
 * The period table (user request 2026-12-14, it replaced one card per day):
 * one client-side AG Grid for every loaded day, the column header once at the
 * top. Each day opens with a full-width header row (`TimeEntryDayHeader`),
 * followed by its voci and their open notes (spec 0460 D-2). Built directly on
 * `AgGridReact` (spec 0122 D-14: fixed columns, no `TableDefinition`). The
 * grid grows with its rows (`autoHeight`) so the page keeps one scroll and the
 * day list's infinite-scroll sentinel stays right below it.
 */

import { createContext, useCallback, useContext, useEffect, useMemo, useRef, useState } from 'react'
import type { ICellRendererParams, IsFullWidthRowParams, RowHeightParams } from 'ag-grid-community'
import { useTranslation } from 'react-i18next'
import { AgGridReact } from 'ag-grid-react'
import { NotepadText } from 'lucide-react'
import { AG_GRID_LOCALE_EN, AG_GRID_LOCALE_IT } from '@ag-grid-community/locale'
import {
  AlertDialog,
  AlertDialogAction,
  AlertDialogCancel,
  AlertDialogContent,
  AlertDialogDescription,
  AlertDialogFooter,
  AlertDialogHeader,
  AlertDialogTitle,
} from '@/components/ui/alert-dialog'
import { Skeleton } from '@/components/ui/skeleton'
import { setupAgGrid } from '@/components/data-table/ag-grid-setup'
import { buildDataTableTheme } from '@/components/data-table/data-table-theme'
import { useUiScale } from '@/features/appearance/ui-scale-context'
import { buildTimeEntryColumns } from '@/features/time-entries/days/time-entry-entries-columns'
import { TimeEntryDayHeader } from '@/features/time-entries/days/time-entry-day-header'
import {
  buildPeriodRows,
  isFullWidthPeriodRow,
  periodRowHeight,
  periodRowId,
  type DayHeaderRow,
  type PeriodRow,
} from '@/features/time-entries/days/time-entry-period-rows'
import { toggleInSet } from '@/features/time-entries/days/use-day-collapse'
import { useTimeEntryRowMutations } from '@/features/time-entries/days/use-time-entry-row-mutations'
import { useTimeEntryTaskTypeOptions } from '@/features/time-entries/days/use-time-entry-task-type-options'
import type { DaySummary, TimeEntry } from '@/features/time-entries/types'

setupAgGrid()

/** Same framed surface as the shared `TableView` block, so this grid reads like every other module's table. */
const GRID_FRAME_CLASS = 'overflow-hidden rounded-xl border border-border bg-card shadow-sm'

const SKELETON_ROW_COUNT = 6

/** What the day header rows need from the table; React context reaches AG Grid's renderer portals. */
interface DayHeaderActions {
  canWrite: boolean
  selectedUserId?: number
  onToggleDay: (date: string) => void
  onCreateForDate: (date: string) => void
  onDayHeaderMeasured: (date: string, height: number) => void
}

const DayHeaderActionsContext = createContext<DayHeaderActions | null>(null)

const isFullWidthRow = (params: IsFullWidthRowParams<PeriodRow>) => isFullWidthPeriodRow(params.rowNode.data)

/**
 * A day header sized to its content: the band wraps on narrow screens, so the
 * row follows the measured height (same mechanism as
 * the opportunity quotes detail renderer).
 */
function DayHeaderRowRenderer({ row, node, api }: { row: DayHeaderRow } & Pick<ICellRendererParams<PeriodRow>, 'node' | 'api'>) {
  const actions = useContext(DayHeaderActionsContext)
  const contentRef = useRef<HTMLDivElement>(null)
  const date = row.day.date
  const onMeasured = actions?.onDayHeaderMeasured

  useEffect(() => {
    const element = contentRef.current
    if (!element || !node || !api || !onMeasured || typeof ResizeObserver === 'undefined') {
      return
    }
    const observer = new ResizeObserver(() => {
      const height = element.offsetHeight
      onMeasured(date, height)
      if (node.rowHeight !== height) {
        node.setRowHeight(height)
        api.onRowHeightChanged()
      }
    })
    observer.observe(element)
    return () => observer.disconnect()
  }, [api, date, node, onMeasured])

  if (!actions) {
    return null
  }

  return (
    <div ref={contentRef}>
      <TimeEntryDayHeader
        canWrite={actions.canWrite}
        day={row.day}
        isCollapsed={row.isCollapsed}
        onCreateForDate={actions.onCreateForDate}
        onToggle={actions.onToggleDay}
        selectedUserId={actions.selectedUserId}
      />
    </div>
  )
}

/**
 * The open note (spec 0460 D-2): read-only, full width, scrolling when long,
 * named by its field label. Amber like the chip that opens it (user request
 * 2026-12-15); the 18px leading matches `noteRowHeight`'s line estimate.
 */
function NoteRow({ entry }: { entry: TimeEntry }) {
  const { t } = useTranslation()
  return (
    <div className="h-full overflow-y-auto border-l-[3px] border-amber-400 bg-amber-50/70 px-3 py-2 text-xs leading-[18px] break-words whitespace-pre-wrap text-foreground dark:border-amber-500 dark:bg-amber-950/25">
      <span className="mr-1.5 inline-flex items-center gap-1 align-top font-semibold text-amber-800 dark:text-amber-200">
        <NotepadText aria-hidden="true" className="size-3" />
        {t('timeEntries.table.noteRowLabel')}:
      </span>
      {entry.notes}
    </div>
  )
}

function PeriodFullWidthRow({ data, node, api }: ICellRendererParams<PeriodRow>) {
  if (data?.kind === 'day') {
    return <DayHeaderRowRenderer api={api} node={node} row={data} />
  }

  return data?.kind === 'note' ? <NoteRow entry={data.entry} /> : null
}

interface TimeEntriesPeriodTableProps {
  days: DaySummary[]
  canWrite: boolean
  /** Spec 0460 D-4: adds the Costo column. */
  canViewCost: boolean
  /** The dashboard's selected user (D-8), forwarded to every day note's payload. */
  selectedUserId?: number
  /** Days showing only their header (`useDayCollapse`, owned by the day list for its bulk command). */
  collapsedDates: ReadonlySet<string>
  onToggleDay: (date: string) => void
  onEditEntry: (entryId: number) => void
  onCreateForDate: (date: string) => void
}

export function TimeEntriesPeriodTable({
  days,
  collapsedDates,
  onToggleDay,
  canWrite,
  canViewCost,
  selectedUserId,
  onEditEntry,
  onCreateForDate,
}: TimeEntriesPeriodTableProps) {
  const { t, i18n } = useTranslation()
  const { factor } = useUiScale()
  const { options: taskTypeOptions } = useTimeEntryTaskTypeOptions(canWrite)
  const { changeType, deleteEntry, isDeleting } = useTimeEntryRowMutations()
  const [deletingEntry, setDeletingEntry] = useState<TimeEntry | null>(null)
  const [expandedNoteIds, setExpandedNoteIds] = useState<ReadonlySet<number>>(() => new Set())
  // Last measured height of each day header: a re-created row node starts from it, not from the estimate.
  const dayHeaderHeights = useRef(new Map<string, number>())

  const toggleNote = useCallback((entryId: number) => {
    setExpandedNoteIds((current) => toggleInSet(current, entryId))
  }, [])
  const rememberDayHeaderHeight = useCallback((date: string, height: number) => {
    dayHeaderHeights.current.set(date, height)
  }, [])

  const rows = useMemo(() => buildPeriodRows(days, collapsedDates, expandedNoteIds), [days, collapsedDates, expandedNoteIds])
  const getRowHeight = useCallback(
    (params: RowHeightParams<PeriodRow>) =>
      periodRowHeight(
        params.data,
        factor,
        params.data?.kind === 'day' ? dayHeaderHeights.current.get(params.data.day.date) : undefined,
      ),
    [factor],
  )
  const headerActions = useMemo<DayHeaderActions>(
    () => ({
      canWrite,
      selectedUserId,
      onToggleDay,
      onCreateForDate,
      onDayHeaderMeasured: rememberDayHeaderHeight,
    }),
    [canWrite, onCreateForDate, onToggleDay, rememberDayHeaderHeight, selectedUserId],
  )

  const theme = useMemo(() => buildDataTableTheme(factor), [factor])
  const localeText = useMemo(
    () => (i18n.language.startsWith('it') ? AG_GRID_LOCALE_IT : AG_GRID_LOCALE_EN),
    [i18n.language],
  )
  const columnDefs = useMemo(
    () =>
      buildTimeEntryColumns({
        canWrite,
        canViewCost,
        expandedNoteIds,
        onToggleNote: toggleNote,
        taskTypeOptions,
        onEditEntry,
        onChangeType: changeType,
        onRequestDelete: setDeletingEntry,
        t,
      }),
    [canViewCost, canWrite, changeType, expandedNoteIds, onEditEntry, t, taskTypeOptions, toggleNote],
  )

  const confirmDelete = () => {
    if (!deletingEntry) {
      return
    }
    deleteEntry(deletingEntry.id)
    setDeletingEntry(null)
  }

  return (
    <DayHeaderActionsContext.Provider value={headerActions}>
      <div className={GRID_FRAME_CLASS}>
        <AgGridReact<PeriodRow>
          columnDefs={columnDefs}
          domLayout="autoHeight"
          fullWidthCellRenderer={PeriodFullWidthRow}
          getRowHeight={getRowHeight}
          getRowId={(params) => periodRowId(params.data)}
          isFullWidthRow={isFullWidthRow}
          localeText={localeText}
          // Keep a dragged column order across a `columnDefs` rebuild (task type options load, language change):
          // the AG Grid default re-reads the order from the array and would undo the move.
          maintainColumnOrder
          rowData={rows}
          suppressCellFocus
          suppressContextMenu
          theme={theme}
        />
      </div>

      <AlertDialog onOpenChange={(open) => !open && setDeletingEntry(null)} open={deletingEntry !== null}>
        <AlertDialogContent>
          <AlertDialogHeader>
            <AlertDialogTitle>{t('timeEntries.table.deleteTitle')}</AlertDialogTitle>
            <AlertDialogDescription>{t('timeEntries.table.deleteDescription')}</AlertDialogDescription>
          </AlertDialogHeader>
          <AlertDialogFooter>
            <AlertDialogCancel>{t('timeEntries.table.cancel')}</AlertDialogCancel>
            <AlertDialogAction disabled={isDeleting} onClick={confirmDelete}>
              {t('timeEntries.table.delete')}
            </AlertDialogAction>
          </AlertDialogFooter>
        </AlertDialogContent>
      </AlertDialog>
    </DayHeaderActionsContext.Provider>
  )
}

/** Loading placeholder shaped like the table: a day header band and a few voci. */
export function TimeEntriesPeriodTableSkeleton() {
  return (
    <div className={GRID_FRAME_CLASS}>
      <div className="flex flex-wrap items-center gap-3 border-b border-border bg-muted/20 px-3 py-2">
        <Skeleton className="h-5 w-24 rounded-full" />
        <Skeleton className="h-4 w-28" />
        <Skeleton className="h-6 w-20 rounded-md" />
        <Skeleton className="h-6 w-20 rounded-md" />
      </div>
      <div className="space-y-2 p-3">
        {Array.from({ length: SKELETON_ROW_COUNT }).map((_, index) => (
          <Skeleton className="h-6 w-full" key={index} />
        ))}
      </div>
    </div>
  )
}
