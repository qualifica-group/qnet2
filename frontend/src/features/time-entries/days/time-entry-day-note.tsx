/**
 * The day note (spec 0122 D-13/AC-036) as a compact icon button in the day
 * header (user request 2026-12-14): its tooltip says "Aggiungi una nota per
 * questa giornata" or shows the note, a click opens it in a popover. Plain
 * `Textarea` (D-2: no rich text), saved when the popover closes only if the
 * trimmed value changed (`useTimeEntryDayNote`). Read-only when `canWrite` is
 * false, hidden entirely when also empty.
 */

import { useState } from 'react'
import { useTranslation } from 'react-i18next'
import { NotepadText, StickyNote } from 'lucide-react'
import { Button } from '@/components/ui/button'
import { Popover, PopoverContent, PopoverTrigger } from '@/components/ui/popover'
import { Textarea } from '@/components/ui/textarea'
import { Tooltip, TooltipContent, TooltipTrigger } from '@/components/ui/tooltip'
import { cn } from '@/lib/utils'
import { badgeColorClass } from '@/features/table/cell-renderers'
import { useTimeEntryDayNote } from '@/features/time-entries/days/use-time-entry-day-note'

interface TimeEntryDayNoteProps {
  date: string
  note: string | null
  canWrite: boolean
  /** The dashboard's selected user (D-8), forwarded to the save payload. */
  selectedUserId?: number
}

export function TimeEntryDayNote({ date, note, canWrite, selectedUserId }: TimeEntryDayNoteProps) {
  const { t } = useTranslation()
  const value = note ?? ''
  const hasNote = value.trim() !== ''
  const { save, isSaving } = useTimeEntryDayNote({ date, note: value, selectedUserId })
  const [isOpen, setIsOpen] = useState(false)
  const [draft, setDraft] = useState(value)

  if (!canWrite && !hasNote) {
    return null
  }

  const handleOpenChange = (open: boolean) => {
    if (open) {
      // Seeds the draft right as the popover opens (not via an effect, react-hooks.md).
      setDraft(value)
    } else if (canWrite) {
      save(draft)
    }
    setIsOpen(open)
  }
  const label = hasNote ? t('timeEntries.dayCard.noteTitle') : t('timeEntries.dayCard.notePlaceholder')

  return (
    <Popover onOpenChange={handleOpenChange} open={isOpen}>
      <Tooltip>
        <TooltipTrigger asChild>
          <PopoverTrigger asChild>
            {/* User requests 2026-12-14: a written note reads as a filled, framed sticky note with a written-page
                icon; an empty one stays a dashed outline. The label tells them apart too, not the colour alone. */}
            <Button
              aria-label={label}
              className={cn(
                'size-6 shrink-0 p-0',
                hasNote
                  ? cn(badgeColorClass('amber'), 'border-amber-500 hover:bg-amber-200 dark:border-amber-400 dark:hover:bg-amber-900/60')
                  : 'border-dashed text-muted-foreground',
              )}
              disabled={isSaving}
              type="button"
              variant="outline"
            >
              {hasNote ? (
                <NotepadText aria-hidden="true" className="size-3.5" />
              ) : (
                <StickyNote aria-hidden="true" className="size-3.5" />
              )}
            </Button>
          </PopoverTrigger>
        </TooltipTrigger>
        <TooltipContent className="max-w-xs whitespace-pre-wrap" side="top">
          {hasNote ? <span className="line-clamp-6">{value}</span> : label}
        </TooltipContent>
      </Tooltip>
      <PopoverContent align="end" className="w-80 space-y-2 p-3">
        <div className="flex items-center gap-1.5 text-xs font-semibold text-foreground">
          <StickyNote aria-hidden="true" className="size-3.5 text-muted-foreground" />
          {t('timeEntries.dayCard.noteTitle')}
        </div>
        {canWrite ? (
          <Textarea
            aria-label={t('timeEntries.dayCard.noteTitle')}
            autoFocus
            className="min-h-24 text-xs"
            onChange={(event) => setDraft(event.target.value)}
            placeholder={t('timeEntries.dayCard.notePlaceholder')}
            value={draft}
          />
        ) : (
          <p className="max-h-60 overflow-y-auto text-xs leading-5 whitespace-pre-wrap text-foreground">{value}</p>
        )}
      </PopoverContent>
    </Popover>
  )
}
