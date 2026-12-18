/**
 * The header row of one day in the period table (user requests 2026-12-14):
 * a status-coloured edge, then one line with the date chip (also the toggle
 * that hides or shows the day's voci), today / rest-day / status / absence
 * marks, the workload bar with tracked over target and the gap to it (the task
 * types live in its tooltips), cost, number of voci, the day note button and
 * the "+" for a new time entry. Everything about the day reads at a glance on
 * one line, collapsed or not.
 */

import type { ReactNode } from 'react'
import { useTranslation } from 'react-i18next'
import { AlertCircle, ChevronRight, Coins, ListChecks, Plus } from 'lucide-react'
import { Badge } from '@/components/ui/badge'
import { Button } from '@/components/ui/button'
import { Tooltip, TooltipContent, TooltipTrigger } from '@/components/ui/tooltip'
import { cn } from '@/lib/utils'
import { formatDate } from '@/lib/formatting/date-display'
import { swatchClassFor } from '@/features/custom-fields/badge-color-tokens'
import { DAILY_STATUS_META, dailyStatusBadgeClass } from '@/features/time-entries/time-entry-constants'
import { formatCostCents, formatMinutesLabel } from '@/features/time-entries/time-entry-format'
import { getTodayDateKey, parseDateString } from '@/features/time-entries/time-entry-period'
import { buildDayComposition } from '@/features/time-entries/days/time-entry-day-view-model'
import { TimeEntryDayComposition } from '@/features/time-entries/days/time-entry-day-composition'
import { TimeEntryDayAbsences } from '@/features/time-entries/days/time-entry-day-absences'
import { TimeEntryDayNote } from '@/features/time-entries/days/time-entry-day-note'
import type { DaySummary, TimeEntryCostSummary } from '@/features/time-entries/types'

export interface TimeEntryDayHeaderProps {
  day: DaySummary
  isCollapsed: boolean
  onToggle: (date: string) => void
  canWrite: boolean
  /** The dashboard's selected user (D-8), forwarded to the day note's payload. */
  selectedUserId?: number
  onCreateForDate: (date: string) => void
}

/**
 * A compact figure of the header, as tall as the icon buttons beside it (user request 2026-12-14): icon and
 * value on screen, the full label in the tooltip and for screen readers.
 */
function DayStat({ icon, value, label, muted }: { icon: ReactNode; value: ReactNode; label: string; muted?: boolean }) {
  return (
    <Tooltip>
      <TooltipTrigger asChild>
        <span
          className={cn(
            'inline-flex h-6 shrink-0 items-center gap-1 rounded-md border border-border bg-card px-1.5 text-[11px] font-medium tabular-nums',
            muted ? 'text-muted-foreground' : 'text-foreground',
          )}
          tabIndex={0}
        >
          {icon}
          <span aria-hidden="true">{value}</span>
          <span className="sr-only">{label}</span>
        </span>
      </TooltipTrigger>
      <TooltipContent className="max-w-xs" side="top">
        {label}
      </TooltipContent>
    </Tooltip>
  )
}

/** Spec 0460 D-3: the day's cost; the minutes without an hourly cost are named, never silently dropped. */
function DayCostStat({ cost }: { cost: TimeEntryCostSummary }) {
  const { t } = useTranslation()
  const amount = formatCostCents(cost.total_cents)
  const unpriced =
    cost.unpriced_minutes > 0
      ? t('timeEntries.cost.unpricedMinutes', { duration: formatMinutesLabel(cost.unpriced_minutes) })
      : null

  return (
    <DayStat
      icon={<Coins aria-hidden="true" className="size-3.5 text-muted-foreground" />}
      label={[`${t('timeEntries.cost.label')} ${amount}`, unpriced].filter(Boolean).join(' - ')}
      value={
        <span className="inline-flex items-center gap-1">
          {amount}
          {unpriced ? <AlertCircle className="size-3 text-amber-600 dark:text-amber-400" /> : null}
        </span>
      }
    />
  )
}

/** Calendar-style chip: short month over the day number. */
function DateChip({ date, locale, isToday }: { date: Date; locale: string; isToday: boolean }) {
  return (
    <span
      className={cn(
        'flex w-9 shrink-0 flex-col items-center rounded-md border py-0.5 leading-none',
        isToday ? 'border-primary bg-primary text-primary-foreground' : 'border-border bg-card text-foreground',
      )}
    >
      <span className={cn('text-[9px] font-medium uppercase', isToday ? 'opacity-90' : 'text-muted-foreground')}>
        {new Intl.DateTimeFormat(locale, { month: 'short' }).format(date).replace('.', '')}
      </span>
      <span className="text-sm font-semibold">{date.getDate()}</span>
    </span>
  )
}

function capitalize(label: string): string {
  return label.charAt(0).toUpperCase() + label.slice(1)
}

export function TimeEntryDayHeader({
  day,
  isCollapsed,
  onToggle,
  canWrite,
  selectedUserId,
  onCreateForDate,
}: TimeEntryDayHeaderProps) {
  const { t, i18n } = useTranslation()
  const statusMeta = DAILY_STATUS_META[day.status]
  const StatusIcon = statusMeta.icon
  const composition = buildDayComposition(day)
  const parsedDate = parseDateString(day.date)
  const isToday = day.date === getTodayDateKey()
  const restDayLabel = day.is_holiday
    ? t('timeEntries.dayCard.holiday')
    : day.is_non_working_day && day.closure === null
      ? t('timeEntries.dayCard.nonWorkingDay')
      : null
  const toggleLabel = isCollapsed ? t('timeEntries.dayCard.showEntries') : t('timeEntries.dayCard.hideEntries')

  return (
    <div
      className={cn('flex border-t border-border', isToday ? 'bg-primary/5' : 'bg-muted/20')}
      data-day-header
    >
      {/* Status edge: the colour repeats the status badge, which carries icon and label (never colour alone). */}
      <span aria-hidden="true" className={cn('w-1 shrink-0', swatchClassFor(statusMeta.colorToken))} />

      <div className="min-w-0 flex-1 py-2 pr-3 pl-2">
        <div className="flex flex-wrap items-center gap-x-3 gap-y-2">
          <button
            aria-expanded={!isCollapsed}
            aria-label={toggleLabel}
            className="group flex shrink-0 items-center gap-2 rounded-md px-1 py-0.5 text-left transition-colors hover:bg-muted/60 focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
            onClick={() => onToggle(day.date)}
            title={toggleLabel}
            type="button"
          >
            <ChevronRight
              aria-hidden="true"
              className={cn(
                'size-4 text-muted-foreground transition-transform duration-200 group-hover:text-foreground',
                !isCollapsed && 'rotate-90',
              )}
            />
            {parsedDate ? <DateChip date={parsedDate} isToday={isToday} locale={i18n.language} /> : null}
            <span className="leading-tight">
              <span className="block text-sm font-semibold text-foreground">
                {parsedDate ? capitalize(new Intl.DateTimeFormat(i18n.language, { weekday: 'long' }).format(parsedDate)) : ''}
              </span>
              <span className="block text-[11px] text-muted-foreground">{formatDate(day.date)}</span>
            </span>
          </button>

          <div className="flex flex-wrap items-center gap-1.5">
            {isToday ? <Badge className="px-1.5 py-0 text-[11px]">{t('timeEntries.dayCard.today')}</Badge> : null}
            {restDayLabel ? (
              <Badge className="px-1.5 py-0 text-[11px]" variant="outline">
                {restDayLabel}
              </Badge>
            ) : null}
            <Badge className={cn('gap-1 px-1.5 py-0 text-[11px]', dailyStatusBadgeClass(day.status))} variant="outline">
              <StatusIcon aria-hidden="true" className="size-3" />
              {t(`timeEntries.dailyStatus.${statusMeta.labelKey}`)}
            </Badge>
            <TimeEntryDayAbsences absences={day.absences} closure={day.closure} />
          </div>

          <TimeEntryDayComposition composition={composition} day={day} />

          <div className="ml-auto flex shrink-0 items-center gap-1.5">
            {day.cost ? <DayCostStat cost={day.cost} /> : null}
            <DayStat
              icon={<ListChecks aria-hidden="true" className="size-3.5 text-muted-foreground" />}
              label={t('timeEntries.dayCard.entryCount', { count: day.entries.length })}
              muted={day.entries.length === 0}
              value={day.entries.length}
            />
            <TimeEntryDayNote canWrite={canWrite} date={day.date} note={day.day_note} selectedUserId={selectedUserId} />
            {canWrite ? (
              <Tooltip>
                <TooltipTrigger asChild>
                  <Button
                    aria-label={t('timeEntries.page.newTimeEntry')}
                    className="size-6 shrink-0 p-0"
                    onClick={() => onCreateForDate(day.date)}
                    type="button"
                  >
                    <Plus aria-hidden="true" className="size-3.5" />
                  </Button>
                </TooltipTrigger>
                <TooltipContent side="top">{t('timeEntries.page.newTimeEntry')}</TooltipContent>
              </Tooltip>
            ) : null}
          </div>
        </div>
      </div>
    </div>
  )
}
