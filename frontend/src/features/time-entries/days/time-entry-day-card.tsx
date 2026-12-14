/**
 * One day of the dashboard list (spec 0122 AC-035/AC-036): a compact band with
 * status, date, figures and absences (spec 0460 D-1, it replaced q-net's left
 * rail), then the workload composition + day note + (when expanded) the
 * entries table at full width. Today is always expanded and has no collapse
 * control.
 */

import { useTranslation } from 'react-i18next'
import { ChevronDown, ChevronUp, Plus } from 'lucide-react'
import { Badge } from '@/components/ui/badge'
import { Button } from '@/components/ui/button'
import { Card, CardContent } from '@/components/ui/card'
import { Collapsible, CollapsibleContent } from '@/components/ui/collapsible'
import { Skeleton } from '@/components/ui/skeleton'
import { cn } from '@/lib/utils'
import { formatDate } from '@/lib/formatting/date-display'
import { badgeColorClass } from '@/features/table/cell-renderers'
import { DAILY_STATUS_META, dailyStatusBadgeClass } from '@/features/time-entries/time-entry-constants'
import { formatCostCents, formatMinutesLabel } from '@/features/time-entries/time-entry-format'
import { parseDateString } from '@/features/time-entries/time-entry-period'
import { TimeEntryDayComposition } from '@/features/time-entries/days/time-entry-day-composition'
import { TimeEntryDayEntriesTable } from '@/features/time-entries/days/time-entry-day-entries-table'
import { TimeEntryDayAbsences } from '@/features/time-entries/days/time-entry-day-absences'
import { TimeEntryDayNote } from '@/features/time-entries/days/time-entry-day-note'
import type { DaySummary, TimeEntryCostSummary } from '@/features/time-entries/types'

interface TimeEntryDayCardProps {
  day: DaySummary
  isToday: boolean
  isExpanded: boolean
  onToggle: () => void
  canWrite: boolean
  /** Spec 0460 D-4: the entries table shows the Costo column. */
  canViewCost: boolean
  /** The dashboard's selected user (D-8), forwarded to the day note's payload. */
  selectedUserId?: number
  onEditEntry: (entryId: number) => void
  onCreateForDate: (date: string) => void
}

const FIGURE_CLASS =
  'flex items-center gap-1.5 rounded-md border border-border bg-card px-2 py-0.5 text-[11px] font-medium text-foreground'

function DayFigure({ label, value }: { label: string; value: string }) {
  return (
    <div className={FIGURE_CLASS}>
      <span className="text-muted-foreground">{label}</span>
      <span className="tabular-nums">{value}</span>
    </div>
  )
}

/** Spec 0460 D-3: the day's cost; the minutes without an hourly cost are named, never silently dropped. */
function DayCostFigure({ cost }: { cost: TimeEntryCostSummary }) {
  const { t } = useTranslation()
  return (
    <div className={FIGURE_CLASS}>
      <span className="text-muted-foreground">{t('timeEntries.cost.label')}</span>
      <span className="tabular-nums">{formatCostCents(cost.total_cents)}</span>
      {cost.unpriced_minutes > 0 ? (
        <span className="text-muted-foreground">
          {t('timeEntries.cost.unpricedMinutes', { duration: formatMinutesLabel(cost.unpriced_minutes) })}
        </span>
      ) : null}
    </div>
  )
}

/** Capitalized long weekday name in the app's active language. */
function weekdayLabel(date: string, locale: string): string {
  const parsed = parseDateString(date)
  if (!parsed) {
    return ''
  }
  const label = new Intl.DateTimeFormat(locale, { weekday: 'long' }).format(parsed)
  return label.charAt(0).toUpperCase() + label.slice(1)
}

export function TimeEntryDayCard({
  day,
  isToday,
  isExpanded,
  onToggle,
  canWrite,
  canViewCost,
  selectedUserId,
  onEditEntry,
  onCreateForDate,
}: TimeEntryDayCardProps) {
  const { t, i18n } = useTranslation()
  const statusMeta = DAILY_STATUS_META[day.status]
  const StatusIcon = statusMeta.icon
  const canToggle = !isToday

  const handleCompositionKeyDown = (event: React.KeyboardEvent<HTMLDivElement>) => {
    if (canToggle && (event.key === 'Enter' || event.key === ' ')) {
      event.preventDefault()
      onToggle()
    }
  }

  const hasDayNoteSlot = canWrite || Boolean(day.day_note)
  // Clicks inside the note never reach the card's own expand/collapse handlers.
  const dayNote = (
    <div onClick={(event) => event.stopPropagation()}>
      <TimeEntryDayNote canWrite={canWrite} date={day.date} note={day.day_note} selectedUserId={selectedUserId} />
    </div>
  )

  return (
    <Card className="gap-0 overflow-hidden py-0" data-day-card>
      <CardContent className="p-0">
        {/* Spec 0460 D-1: the day summary is one compact band, the voci get the full card width below it. */}
        <div className="flex flex-wrap items-center gap-x-3 gap-y-1.5 border-b border-border bg-muted/15 px-3 py-2">
          <Badge className={cn('gap-1.5', dailyStatusBadgeClass(day.status))} variant="outline">
            <StatusIcon aria-hidden="true" className="size-3.5" />
            {t(`timeEntries.dailyStatus.${statusMeta.labelKey}`)}
          </Badge>
          <div className="flex items-baseline gap-1.5">
            <span className="text-sm font-semibold text-foreground">{formatDate(day.date)}</span>
            <span className="text-xs text-muted-foreground">{weekdayLabel(day.date, i18n.language)}</span>
          </div>
          <Badge className={cn('gap-1.5', badgeColorClass(day.is_active ? 'emerald' : 'slate'))} variant="outline">
            <span className={cn('size-2 rounded-full', day.is_active ? 'bg-emerald-500' : 'bg-slate-400')} />
            {t(`timeEntries.filters.isActiveOptions.${day.is_active}`)}
          </Badge>
          <DayFigure label={t('timeEntries.kpi.tracked')} value={formatMinutesLabel(day.total_minutes)} />
          <DayFigure label={t('timeEntries.dayCard.utilization')} value={`${Math.round(day.utilization_percentage)}%`} />
          {day.cost ? <DayCostFigure cost={day.cost} /> : null}
          <TimeEntryDayAbsences absences={day.absences} closure={day.closure} />
          {canToggle ? (
            <Button
              aria-label={isExpanded ? t('timeEntries.dayCard.collapse') : t('timeEntries.dayCard.expand')}
              className="ml-auto"
              onClick={onToggle}
              size="icon-sm"
              type="button"
              variant="ghost"
            >
              {isExpanded ? <ChevronUp className="size-4" /> : <ChevronDown className="size-4" />}
            </Button>
          ) : null}
        </div>

        <div className={cn('min-w-0', isExpanded ? 'p-3' : 'px-3 py-2')}>
          <div
            className={cn(
              isExpanded ? 'rounded-xl border border-border bg-card p-3' : 'border-0 bg-transparent px-1 py-1',
              canToggle ? 'cursor-pointer' : undefined,
            )}
            onClick={canToggle ? onToggle : undefined}
            onKeyDown={canToggle ? handleCompositionKeyDown : undefined}
            role={canToggle ? 'button' : undefined}
            tabIndex={canToggle ? 0 : undefined}
          >
            <TimeEntryDayComposition
              canCreate={canWrite}
              day={day}
              dayNote={hasDayNoteSlot ? dayNote : undefined}
              isExpanded={isExpanded}
              onCreateForDate={() => onCreateForDate(day.date)}
            />
          </div>

          {/* The day note row and the entries slide open and closed (user requests 2026-12-14), same height
              animation as the form sections. */}
          <Collapsible open={isExpanded}>
            <CollapsibleContent className="form-section-collapsible-content">
              {/* The day note on the left, growing into its editor on click, "Nuovo segnatempo" on the right. */}
              {hasDayNoteSlot ? (
                <div className="mt-3 flex items-start gap-2">
                  <div className="min-w-0 flex-1">{dayNote}</div>
                  {canWrite ? (
                    <Button className="shrink-0" onClick={() => onCreateForDate(day.date)} size="sm" type="button">
                      <Plus aria-hidden="true" className="size-4" />
                      {t('timeEntries.page.newTimeEntry')}
                    </Button>
                  ) : null}
                </div>
              ) : null}

              <div className="pt-2">
                <TimeEntryDayEntriesTable
                  canViewCost={canViewCost}
                  canWrite={canWrite}
                  entries={day.entries}
                  onEditEntry={onEditEntry}
                />
              </div>
            </CollapsibleContent>
          </Collapsible>
        </div>
      </CardContent>
    </Card>
  )
}

/** Loading placeholder shaped like a collapsed day card, shown before the first page resolves. */
export function TimeEntryDayCardSkeleton() {
  return (
    <Card className="gap-0 overflow-hidden py-0">
      <CardContent className="p-0">
        <div className="flex flex-wrap items-center gap-3 bg-muted/15 px-3 py-2">
          <Skeleton className="h-5 w-24 rounded-full" />
          <Skeleton className="h-4 w-28" />
          <Skeleton className="h-5 w-20 rounded-full" />
          <Skeleton className="h-6 w-20 rounded-md" />
          <Skeleton className="h-6 w-20 rounded-md" />
        </div>
      </CardContent>
    </Card>
  )
}
