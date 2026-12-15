/**
 * Workload bar of a day header (spec 0122 AC-035, redesigned on user request
 * 2026-12-14): one slim bar with a segment per `task_type` (its own tooltip),
 * the target marker, then tracked / target, the percentage and the gap to the
 * target. Purely presentational — `time-entry-day-view-model.ts` does the math.
 */

import { useTranslation } from 'react-i18next'
import { Badge } from '@/components/ui/badge'
import { Tooltip, TooltipContent, TooltipTrigger } from '@/components/ui/tooltip'
import { cn } from '@/lib/utils'
import { badgeColorClass } from '@/features/table/cell-renderers'
import type { DayComposition } from '@/features/time-entries/days/time-entry-day-view-model'
import { formatMinutesLabel } from '@/features/time-entries/time-entry-format'
import type { DaySummary } from '@/features/time-entries/types'

interface TimeEntryDayCompositionProps {
  day: DaySummary
  composition: DayComposition
}

/** "mancano 30m" while under the target, "+45m oltre" past it; nothing on the target or without one. */
function TargetGap({ deltaMinutes }: { deltaMinutes: number | null }) {
  const { t } = useTranslation()
  if (deltaMinutes === null || deltaMinutes === 0) {
    return null
  }
  const isOver = deltaMinutes > 0
  const duration = formatMinutesLabel(Math.abs(deltaMinutes))

  return (
    <Badge className={cn('shrink-0 px-1.5 py-0 text-[11px]', badgeColorClass(isOver ? 'red' : 'amber'))} variant="outline">
      {isOver ? t('timeEntries.dayCard.overtime', { duration }) : t('timeEntries.dayCard.remaining', { duration })}
    </Badge>
  )
}

export function TimeEntryDayComposition({ day, composition }: TimeEntryDayCompositionProps) {
  const { t } = useTranslation()
  const summary = composition.distribution
    .map((entry) => `${entry.label} ${formatMinutesLabel(entry.minutes)}`)
    .join(', ')

  return (
    <div className="flex min-w-0 flex-1 items-center gap-2.5">
      <div
        aria-label={`${t('timeEntries.dayCard.workloadLabel')}: ${summary || t('timeEntries.dayCard.noEntries')}`}
        className="relative min-w-24 flex-1 py-1"
        role="img"
      >
        <div className="flex h-2 w-full overflow-hidden rounded-full bg-muted/70">
          {composition.segments.map((segment, index) => {
            const entry = composition.distribution[index]
            return (
              <Tooltip key={segment.taskTypeId}>
                <TooltipTrigger asChild>
                  <div
                    className={cn('h-full transition-[filter] hover:brightness-110', segment.barClassName)}
                    style={{ width: `${segment.widthPercent}%` }}
                  />
                </TooltipTrigger>
                <TooltipContent side="top">
                  {t('timeEntries.dayCard.segment', {
                    label: segment.label,
                    duration: formatMinutesLabel(entry?.minutes ?? 0),
                    percentage: entry?.percentage ?? 0,
                  })}
                </TooltipContent>
              </Tooltip>
            )
          })}
        </div>
        {composition.targetOffsetPercent !== null ? (
          <Tooltip>
            <TooltipTrigger asChild>
              <div
                className="absolute inset-y-0 w-0.5 -translate-x-1/2 rounded-full bg-foreground/70"
                style={{ left: `${composition.targetOffsetPercent}%` }}
              />
            </TooltipTrigger>
            <TooltipContent side="top">
              {t('timeEntries.dayCard.targetMarker', { duration: formatMinutesLabel(day.target_minutes) })}
            </TooltipContent>
          </Tooltip>
        ) : null}
      </div>

      <div className="shrink-0 text-xs whitespace-nowrap tabular-nums">
        <span className="font-semibold text-foreground">{formatMinutesLabel(day.total_minutes)}</span>
        {day.target_minutes > 0 ? (
          <span className="text-muted-foreground">
            {' / '}
            {formatMinutesLabel(day.target_minutes)}
            <span className="ml-1.5">{composition.totalOverTargetPercent}%</span>
          </span>
        ) : null}
      </div>
      <TargetGap deltaMinutes={composition.targetDeltaMinutes} />
    </div>
  )
}
