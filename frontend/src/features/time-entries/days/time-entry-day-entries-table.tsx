/**
 * The expanded day card's entries table (spec 0122 D-14): a client-side AG
 * Grid, fixed columns, no SSRM — built directly on `AgGridReact` (like the
 * embedded `QuotesPanelGrid` panel) rather than the backend-driven `DataTable`
 * wrapper, since there is no `TableDefinition` for this frozen schema.
 */

import { useCallback, useMemo, useState } from 'react'
import type { ICellRendererParams, IsFullWidthRowParams, RowHeightParams } from 'ag-grid-community'
import { useTranslation } from 'react-i18next'
import { AgGridReact } from 'ag-grid-react'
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
import { setupAgGrid } from '@/components/data-table/ag-grid-setup'
import { buildDataTableTheme, estimateGridHeight } from '@/components/data-table/data-table-theme'
import { useUiScale } from '@/features/appearance/ui-scale-context'
import { cn } from '@/lib/utils'
import { buildTimeEntryColumns } from '@/features/time-entries/days/time-entry-entries-columns'
import {
  buildDayEntryRows,
  dayEntryRowId,
  noteRowHeight,
  type DayEntryRow,
} from '@/features/time-entries/days/time-entry-note-rows'
import { useTimeEntryRowMutations } from '@/features/time-entries/days/use-time-entry-row-mutations'
import { useTimeEntryTaskTypeOptions } from '@/features/time-entries/days/use-time-entry-task-type-options'
import type { TimeEntry } from '@/features/time-entries/types'

setupAgGrid()

/** Minimum visible rows (D-14: "altezza minima 10 righe come q-net"). */
const MIN_VISIBLE_ROWS = 10

/** Same framed surface as the shared `TableView` block, so this grid reads like every other module's table. */
const GRID_FRAME_CLASS = 'overflow-hidden rounded-xl border border-border bg-card shadow-sm'

const isNoteRow = (params: IsFullWidthRowParams<DayEntryRow>) => params.rowNode.data?.kind === 'note'

/** The open note (spec 0460 D-2): read-only, full width, scrolling when long, named by its field label. */
function NoteRow({ data }: ICellRendererParams<DayEntryRow>) {
  const { t } = useTranslation()
  return (
    <div className="h-full overflow-y-auto border-l-2 border-primary/40 bg-muted/30 px-3 py-2 text-xs break-words whitespace-pre-wrap text-foreground">
      <span className="mr-1.5 font-semibold text-muted-foreground">{t('timeEntries.table.noteRowLabel')}:</span>
      {data?.entry.notes}
    </div>
  )
}

interface TimeEntryDayEntriesTableProps {
  entries: TimeEntry[]
  canWrite: boolean
  /** Spec 0460 D-4: adds the Costo column. */
  canViewCost: boolean
  onEditEntry: (entryId: number) => void
}

export function TimeEntryDayEntriesTable({ entries, canWrite, canViewCost, onEditEntry }: TimeEntryDayEntriesTableProps) {
  const { t, i18n } = useTranslation()
  const { factor } = useUiScale()
  const { options: taskTypeOptions } = useTimeEntryTaskTypeOptions(canWrite)
  const { changeType, deleteEntry, isDeleting } = useTimeEntryRowMutations()
  const [deletingEntry, setDeletingEntry] = useState<TimeEntry | null>(null)
  const [expandedNoteIds, setExpandedNoteIds] = useState<ReadonlySet<number>>(() => new Set())

  const toggleNote = useCallback((entryId: number) => {
    setExpandedNoteIds((current) => {
      const next = new Set(current)
      if (!next.delete(entryId)) {
        next.add(entryId)
      }
      return next
    })
  }, [])
  const rows = useMemo(() => buildDayEntryRows(entries, expandedNoteIds), [entries, expandedNoteIds])
  const getRowHeight = useCallback(
    (params: RowHeightParams<DayEntryRow>) =>
      params.data?.kind === 'note' ? noteRowHeight(params.data.entry.notes ?? '', factor) : undefined,
    [factor],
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

  const noteRowsHeight = rows.reduce(
    (total, row) => total + (row.kind === 'note' ? noteRowHeight(row.entry.notes ?? '', factor) : 0),
    0,
  )
  const gridHeight = estimateGridHeight(Math.max(entries.length, MIN_VISIBLE_ROWS), factor) + noteRowsHeight

  const confirmDelete = () => {
    if (!deletingEntry) {
      return
    }
    deleteEntry(deletingEntry.id)
    setDeletingEntry(null)
  }

  if (entries.length === 0) {
    return (
      <div
        className={cn(GRID_FRAME_CLASS, 'flex items-center justify-center px-4 py-8 text-center text-sm text-muted-foreground')}
        style={{ minHeight: gridHeight }}
      >
        {t('timeEntries.dayCard.noEntries')}
      </div>
    )
  }

  return (
    <>
      <div className={GRID_FRAME_CLASS} style={{ height: gridHeight }}>
        <AgGridReact<DayEntryRow>
          columnDefs={columnDefs}
          fullWidthCellRenderer={NoteRow}
          getRowHeight={getRowHeight}
          getRowId={(params) => dayEntryRowId(params.data)}
          isFullWidthRow={isNoteRow}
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
    </>
  )
}
