import { useTranslation } from 'react-i18next'
import { CalendarClock, Loader2 } from 'lucide-react'
import { Button } from '@/components/ui/button'
import { DateTimeField } from '@/components/date-time-field'
import { formatDateTimeOptionalTime } from '@/lib/formatting/date-display'
import { useRequestNotesCallback } from '@/features/request-management/use-request-notes-callback'

const INPUT_CLASS = 'h-7 text-xs'

interface RequestNotesCallbackProps {
  quoteId: number
  /** The grid row's value, shown until the fresh panel lands. */
  fallbackValue: string | null
}

/**
 * The request's callback date above its notes (ticket #427847), so the
 * operator writing a note sees when the contact is due back — and, when the
 * server lets them edit "Prossimo richiamo" on this request, moves it from
 * here (user directive 2026-11-28). Read-only actors keep the plain text,
 * same format as the grid's "Data richiamo" column: the hour only when set.
 */
export function RequestNotesCallback({ quoteId, fallbackValue }: RequestNotesCallbackProps) {
  const { t } = useTranslation()
  const callback = useRequestNotesCallback(quoteId, fallbackValue)

  if (!callback.editable) {
    const formatted = formatDateTimeOptionalTime(callback.value)
    return (
      <p className="flex items-center gap-1.5 text-muted-foreground">
        <CalendarClock aria-hidden="true" className="size-3.5 shrink-0" />
        {formatted
          ? t('requestManagement.notesDialog.callback', { date: formatted })
          : t('requestManagement.notesDialog.callbackNone')}
      </p>
    )
  }

  return (
    <div className="flex flex-wrap items-center gap-2">
      <span className="flex items-center gap-1.5 text-muted-foreground">
        <CalendarClock aria-hidden="true" className="size-3.5 shrink-0" />
        {t('requestManagement.notesDialog.callbackLabel')}
      </span>
      <DateTimeField
        value={callback.value}
        onChange={callback.setValue}
        dateLabel={t('requestManagement.notesDialog.callbackLabel')}
        timeLabel={t('requestManagement.workPanel.callback.timeLabel')}
        disabled={callback.isSaving}
        inputClassName={INPUT_CLASS}
        className="min-w-0 flex-1 sm:max-w-sm"
      />
      <Button
        type="button"
        size="xs"
        onClick={callback.save}
        disabled={!callback.isDirty || callback.isSaving}
      >
        {callback.isSaving ? <Loader2 aria-hidden="true" className="animate-spin" /> : null}
        {t('requestManagement.notesDialog.callbackSave')}
      </Button>
    </div>
  )
}
