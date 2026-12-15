/**
 * The "Panoramica" card (spec 0122 D-11, AC-034): Target di periodo,
 * Tracciato, Focus medio, Anomalie, plus Costo for the holders of
 * `time-entries.viewCost` (spec 0460 D-4). Compact stat tiles in the style of
 * the day header (user request 2026-12-15), tinted through
 * `TIME_ENTRY_KPI_TONE_CLASSES`.
 */

import type { LucideIcon } from 'lucide-react'
import { useTranslation } from 'react-i18next'
import { AlertTriangle, BarChart3, Clock, Coins, Target, TrendingDown, TrendingUp } from 'lucide-react'
import { cn } from '@/lib/utils'
import { formatCostCents, formatMinutesLabel } from '@/features/time-entries/time-entry-format'
import {
  TIME_ENTRY_ANOMALY_PILL_CLASSES,
  TIME_ENTRY_KPI_TONE_CLASSES,
  type TimeEntryKpiTone,
} from '@/features/time-entries/dashboard/time-entry-kpi-tone'
import { TimeEntryPanelCard } from '@/features/time-entries/dashboard/time-entry-panel-card'
import { TimeEntryStatTile, TimeEntryStatTileSkeleton } from '@/features/time-entries/dashboard/time-entry-stat-tile'
import type { OverviewStats } from '@/features/time-entries/types'

const SKELETON_TILES = 4

interface TimeEntriesOverviewTilesProps {
  overview?: OverviewStats
  isLoading?: boolean
  className?: string
}

function ToneIcon({ icon: Icon, tone }: { icon: LucideIcon; tone: TimeEntryKpiTone }) {
  return <Icon aria-hidden="true" className={cn('size-3.5 shrink-0', TIME_ENTRY_KPI_TONE_CLASSES[tone].icon)} />
}

function AnomalyPill({ kind, count, label }: { kind: 'over' | 'under'; count: number; label: string }) {
  const Icon = kind === 'over' ? TrendingUp : TrendingDown
  return (
    <span
      className={cn(
        'inline-flex items-center gap-1 rounded-full px-1.5 font-medium',
        TIME_ENTRY_ANOMALY_PILL_CLASSES[kind],
      )}
    >
      <Icon className="size-3" aria-hidden="true" />
      <span className="font-semibold">{count}</span>
      <span>{label}</span>
    </span>
  )
}

/** Share of the period target already tracked; undefined without a target. */
function trackedPercent(overview: OverviewStats): number | undefined {
  if (overview.period_target_minutes <= 0) {
    return undefined
  }
  return (overview.tracked_minutes / overview.period_target_minutes) * 100
}

export function TimeEntriesOverviewTiles({ overview, isLoading = false, className }: TimeEntriesOverviewTilesProps) {
  const { t } = useTranslation()

  return (
    <TimeEntryPanelCard className={className} title={t('timeEntries.kpi.title')}>
      <div
        className={cn('grid grid-cols-2 gap-2', overview?.cost ? 'md:grid-cols-3 2xl:grid-cols-5' : 'md:grid-cols-4')}
      >
        {isLoading || !overview ? (
          Array.from({ length: SKELETON_TILES }).map((_, index) => <TimeEntryStatTileSkeleton key={index} />)
        ) : (
          <>
            <TimeEntryStatTile
              hint={t('timeEntries.kpi.periodTargetCaption')}
              icon={<ToneIcon icon={Target} tone="sky" />}
              label={t('timeEntries.kpi.periodTarget')}
              stripClassName={TIME_ENTRY_KPI_TONE_CLASSES.sky.strip}
              value={
                <>
                  {formatMinutesLabel(overview.period_target_minutes)}
                  <span className="ml-1 text-xs font-medium text-muted-foreground">
                    {t('timeEntries.kpi.periodTargetPerDay', {
                      value: formatMinutesLabel(overview.daily_target_minutes),
                    })}
                  </span>
                </>
              }
            />

            <TimeEntryStatTile
              hint={
                overview.tracked_days > 0
                  ? t('timeEntries.kpi.trackedDaysCount', { days: overview.tracked_days })
                  : t('timeEntries.pulse.noData')
              }
              icon={<ToneIcon icon={Clock} tone="emerald" />}
              label={t('timeEntries.kpi.tracked')}
              meterPercent={trackedPercent(overview)}
              stripClassName={TIME_ENTRY_KPI_TONE_CLASSES.emerald.strip}
              value={formatMinutesLabel(overview.tracked_minutes)}
            />

            <TimeEntryStatTile
              hint={t('timeEntries.kpi.averageFocusCaption')}
              icon={<ToneIcon icon={BarChart3} tone="violet" />}
              label={t('timeEntries.kpi.averageFocus')}
              stripClassName={TIME_ENTRY_KPI_TONE_CLASSES.violet.strip}
              value={formatMinutesLabel(overview.average_daily_focus_minutes)}
            />

            <TimeEntryStatTile
              hint={
                <span className="flex flex-wrap gap-1">
                  <AnomalyPill
                    count={overview.anomalies.over_target_days}
                    kind="over"
                    label={t('timeEntries.kpi.anomaliesOverTarget')}
                  />
                  <AnomalyPill
                    count={overview.anomalies.under_target_days}
                    kind="under"
                    label={t('timeEntries.kpi.anomaliesUnderTarget')}
                  />
                </span>
              }
              icon={<ToneIcon icon={AlertTriangle} tone="rose" />}
              label={t('timeEntries.kpi.anomalies')}
              stripClassName={TIME_ENTRY_KPI_TONE_CLASSES.rose.strip}
              value={overview.anomalies.over_target_days + overview.anomalies.under_target_days}
            />

            {overview.cost ? (
              <TimeEntryStatTile
                hint={
                  overview.cost.unpriced_minutes > 0
                    ? t('timeEntries.cost.unpricedMinutes', {
                        duration: formatMinutesLabel(overview.cost.unpriced_minutes),
                      })
                    : t('timeEntries.cost.periodCaption')
                }
                icon={<ToneIcon icon={Coins} tone="amber" />}
                label={t('timeEntries.cost.periodLabel')}
                stripClassName={TIME_ENTRY_KPI_TONE_CLASSES.amber.strip}
                value={formatCostCents(overview.cost.total_cents)}
              />
            ) : null}
          </>
        )}
      </div>
    </TimeEntryPanelCard>
  )
}
