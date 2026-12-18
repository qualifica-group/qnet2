/**
 * The two richer cell renderers of the entries table (spec 0122 D-14): the
 * title cell (type-change dropdown + title that opens the detail + note chip) and the actions cell
 * (Apri/Elimina menu: the detail edits in place, spec 0226). Split out of
 * `time-entry-entries-columns.tsx` to keep both files under the 300-line soft
 * limit (`engineering.md` §6).
 */

import { createElement } from 'react'
import { useTranslation } from 'react-i18next'
import { ChevronDown, MoreHorizontal, NotepadText, PanelRightOpen, Trash2 } from 'lucide-react'
import { Button } from '@/components/ui/button'
import {
  DropdownMenu,
  DropdownMenuContent,
  DropdownMenuItem,
  DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu'
import { Tooltip, TooltipContent, TooltipTrigger } from '@/components/ui/tooltip'
import { badgeColorClass } from '@/features/table/cell-renderers'
import { cn } from '@/lib/utils'
import { resolveTaskTypeIcon } from '@/features/time-entries/days/time-entry-day-view-model'
import { hasNote } from '@/features/time-entries/days/time-entry-period-rows'
import type { TaskTypeForSelectItem } from '@/features/task-types/for-select-api'
import type { TimeEntry } from '@/features/time-entries/types'

/**
 * `createElement`, not JSX: `resolveTaskTypeIcon` returns a component
 * resolved from data, and JSX-ing a variable-held component (`<Icon />`)
 * reads as "declared during render" to `react-hooks/static-components`.
 * Mirrors `cell-renderers.tsx`'s `enumIcon()`.
 */
function renderTaskTypeIcon(icon: string | null, className: string) {
  return createElement(resolveTaskTypeIcon(icon), { 'aria-hidden': 'true', className })
}

interface EntryTitleCellProps {
  entry: TimeEntry
  canWrite: boolean
  taskTypeOptions: TaskTypeForSelectItem[]
  onChangeType: (entry: TimeEntry, taskTypeId: number) => void
  onEditEntry: (entryId: number) => void
  /** Spec 0460 D-2: the note is open in the full-width row under this one (toggled by its chip). */
  isNoteExpanded: boolean
  onToggleNote: (entryId: number) => void
}

export function EntryTitleCell({
  entry,
  canWrite,
  taskTypeOptions,
  onChangeType,
  onEditEntry,
  isNoteExpanded,
  onToggleNote,
}: EntryTitleCellProps) {
  const { t } = useTranslation()
  const canChangeType = canWrite && entry.permissions.update && taskTypeOptions.length > 0
  // User request 2026-12-15: the title opens the segnatempo for whoever may see it (read-only without update).
  const canOpenEntry = entry.permissions.view

  return (
    <div className="flex h-full min-w-0 items-center gap-1.5">
      <DropdownMenu>
        <Tooltip>
          <TooltipTrigger asChild>
            <DropdownMenuTrigger asChild>
              <Button
                aria-label={t('timeEntries.table.changeType')}
                className={cn(
                  'inline-flex size-5 shrink-0 items-center justify-center rounded-md border p-0',
                  badgeColorClass(entry.task_type.color),
                )}
                disabled={!canChangeType}
                type="button"
                variant="ghost"
              >
                {renderTaskTypeIcon(entry.task_type.icon, 'size-3')}
              </Button>
            </DropdownMenuTrigger>
          </TooltipTrigger>
          <TooltipContent side="top">{entry.task_type.name}</TooltipContent>
        </Tooltip>
        <DropdownMenuContent align="start">
          {taskTypeOptions.map((option) => (
            <DropdownMenuItem
              className={cn(option.id === entry.task_type.id ? 'bg-muted' : undefined)}
              key={option.id}
              onSelect={() => onChangeType(entry, option.id)}
            >
              {renderTaskTypeIcon(option.meta.icon, 'size-4')}
              <span>{option.label}</span>
            </DropdownMenuItem>
          ))}
        </DropdownMenuContent>
      </DropdownMenu>
      {/* Single line to fit the shared compact row height: the note chip trails the title and opens the note below. */}
      <div className="flex min-w-0 flex-1 items-center gap-2">
        {/* The tooltip hangs on a wrapper: a disabled button fires no pointer events (Radix guidance). */}
        <Tooltip>
          <TooltipTrigger asChild>
            <span className={cn('flex min-w-0 has-[button:disabled]:cursor-not-allowed', hasNote(entry) ? 'max-w-[60%] shrink-0' : 'shrink')}>
              <button
                className="min-w-0 truncate text-left font-medium enabled:hover:underline disabled:pointer-events-none"
                disabled={!canOpenEntry}
                onClick={() => onEditEntry(entry.id)}
                type="button"
              >
                {entry.title}
              </button>
            </span>
          </TooltipTrigger>
          <TooltipContent className="max-w-sm" side="top">
            {entry.title}
          </TooltipContent>
        </Tooltip>
        <NoteChip entry={entry} isExpanded={isNoteExpanded} onToggle={onToggleNote} />
      </div>
    </div>
  )
}

interface NoteChipProps {
  entry: TimeEntry
  isExpanded: boolean
  onToggle: (entryId: number) => void
}

/**
 * The voce's note right after the title (user request 2026-12-15): a framed
 * amber chip, the same tone as the written day note, so it reads as a note
 * and not as part of the title. The whole chip opens and closes the note in
 * the full-width row below (spec 0460 D-2); the chevron turns with it.
 */
function NoteChip({ entry, isExpanded, onToggle }: NoteChipProps) {
  const { t } = useTranslation()

  if (!hasNote(entry)) {
    return null
  }

  return (
    <button
      aria-expanded={isExpanded}
      aria-label={isExpanded ? t('timeEntries.table.hideNote') : t('timeEntries.table.showNote')}
      className={cn(
        'inline-flex h-5 min-w-0 shrink items-center gap-1 rounded-md border px-1.5 text-xs transition-colors',
        'focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none',
        badgeColorClass('amber'),
        'border-amber-300 hover:border-amber-500 hover:bg-amber-200/70 dark:border-amber-800 dark:hover:border-amber-500 dark:hover:bg-amber-900/60',
        isExpanded ? 'border-amber-500 dark:border-amber-400' : undefined,
      )}
      onClick={() => onToggle(entry.id)}
      type="button"
    >
      <NotepadText aria-hidden="true" className="size-3 shrink-0" />
      <span className="min-w-0 truncate">{entry.notes}</span>
      <ChevronDown aria-hidden="true" className={cn('size-3 shrink-0 transition-transform', isExpanded ? 'rotate-180' : undefined)} />
    </button>
  )
}

interface EntryActionsCellProps {
  entry: TimeEntry
  canWrite: boolean
  actionsLabel: string
  openLabel: string
  deleteLabel: string
  onEditEntry: (entryId: number) => void
  onRequestDelete: (entry: TimeEntry) => void
}

export function EntryActionsCell({
  entry,
  canWrite,
  actionsLabel,
  openLabel,
  deleteLabel,
  onEditEntry,
  onRequestDelete,
}: EntryActionsCellProps) {
  const canOpen = entry.permissions.view
  const canDelete = canWrite && entry.permissions.delete

  if (!canOpen && !canDelete) {
    return null
  }

  return (
    <div className="flex h-full items-center justify-center">
      <DropdownMenu>
        <DropdownMenuTrigger asChild>
          <Button aria-label={actionsLabel} size="icon-xs" type="button" variant="ghost">
            <MoreHorizontal aria-hidden="true" />
          </Button>
        </DropdownMenuTrigger>
        <DropdownMenuContent align="end">
          {canOpen ? (
            <DropdownMenuItem onSelect={() => onEditEntry(entry.id)}>
              <PanelRightOpen aria-hidden="true" className="size-4" />
              {openLabel}
            </DropdownMenuItem>
          ) : null}
          {canDelete ? (
            <DropdownMenuItem onSelect={() => onRequestDelete(entry)} variant="destructive">
              <Trash2 aria-hidden="true" className="size-4" />
              {deleteLabel}
            </DropdownMenuItem>
          ) : null}
        </DropdownMenuContent>
      </DropdownMenu>
    </div>
  )
}
