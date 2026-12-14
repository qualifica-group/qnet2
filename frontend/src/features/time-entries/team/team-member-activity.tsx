/**
 * How a member filled in the segnatempo over the period (spec 0460 D-6): hours,
 * days with voci, voci, voci on a commessa (count and share) and the voci whose
 * note still has to be completed. Shown in both the team and the full-structure
 * view. The notes to complete stand out with text and color, never color alone.
 */

import { useTranslation } from 'react-i18next'
import { cn } from '@/lib/utils'
import { formatMinutesLabel } from '@/features/time-entries/time-entry-format'
import type { TeamMemberActivity as TeamMemberActivityData } from '@/features/time-entries/types'

const PILL_CLASS = 'inline-flex items-center gap-1 rounded-full border border-border/60 bg-background px-2 py-0.5'

function Figure({ label, value, className }: { label: string; value: string; className?: string }) {
  return (
    <span className={cn(PILL_CLASS, className)}>
      <span className="font-semibold text-foreground tabular-nums">{value}</span>
      <span>{label}</span>
    </span>
  )
}

export function TeamMemberActivity({ activity }: { activity: TeamMemberActivityData }) {
  const { t } = useTranslation()
  const percentage = activity.work_order_entry_percentage
  const workOrderValue =
    percentage === null ? String(activity.work_order_entry_count) : `${activity.work_order_entry_count} (${percentage}%)`

  return (
    <div className="mt-1.5 flex flex-wrap items-center gap-1.5 text-[11px] text-muted-foreground">
      <Figure label={t('timeEntries.team.figures.tracked')} value={formatMinutesLabel(activity.tracked_minutes)} />
      <Figure label={t('timeEntries.team.figures.days', { count: activity.tracked_days })} value={String(activity.tracked_days)} />
      <Figure label={t('timeEntries.team.figures.entries', { count: activity.entry_count })} value={String(activity.entry_count)} />
      <Figure label={t('timeEntries.team.figures.withWorkOrder')} value={workOrderValue} />
      <Figure
        label={t('timeEntries.team.figures.missingNotes', { count: activity.missing_note_count })}
        value={String(activity.missing_note_count)}
        className={activity.missing_note_count > 0 ? 'border-amber-500/50 bg-amber-500/10' : undefined}
      />
    </div>
  )
}
