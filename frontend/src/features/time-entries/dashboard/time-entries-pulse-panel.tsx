/**
 * "Polso operativo" card (spec 0122 D-11, AC-034): coverage + primary
 * cluster as two compact stat tiles in the style of the day header (user
 * request 2026-12-15). The cluster tile takes the task type's own colour.
 */

import { useTranslation } from 'react-i18next'
import { CalendarCheck2 } from 'lucide-react'
import { cn } from '@/lib/utils'
import { DynamicIcon } from '@/features/custom-fields/dynamic-icon'
import { swatchClassFor } from '@/features/custom-fields/badge-color-tokens'
import { TimeEntriesClusterBadges } from '@/features/time-entries/dashboard/time-entries-cluster-badges'
import { TimeEntriesOtherClustersPopover } from '@/features/time-entries/dashboard/time-entries-other-clusters-popover'
import { TIME_ENTRY_KPI_TONE_CLASSES } from '@/features/time-entries/dashboard/time-entry-kpi-tone'
import { TimeEntryPanelCard } from '@/features/time-entries/dashboard/time-entry-panel-card'
import { TimeEntryStatTile, TimeEntryStatTileSkeleton } from '@/features/time-entries/dashboard/time-entry-stat-tile'
import type { PulseStats } from '@/features/time-entries/types'

interface TimeEntriesPulsePanelProps {
  pulse?: PulseStats
  isLoading?: boolean
  className?: string
}

const TILES_GRID = 'grid grid-cols-1 gap-2 sm:grid-cols-2'

export function TimeEntriesPulsePanel({ pulse, isLoading = false, className }: TimeEntriesPulsePanelProps) {
  const { t } = useTranslation()

  if (isLoading || !pulse) {
    return (
      <TimeEntryPanelCard className={className} subtitle={t('timeEntries.pulse.subtitle')} title={t('timeEntries.pulse.title')}>
        <div className={TILES_GRID}>
          <TimeEntryStatTileSkeleton />
          <TimeEntryStatTileSkeleton />
        </div>
      </TimeEntryPanelCard>
    )
  }

  const primaryCluster = pulse.primary_cluster
  const swatch = swatchClassFor(primaryCluster?.task_type.color)

  return (
    <TimeEntryPanelCard className={className} subtitle={t('timeEntries.pulse.subtitle')} title={t('timeEntries.pulse.title')}>
      <div className={TILES_GRID}>
        <TimeEntryStatTile
          hint={
            <>
              <span className="block">
                {pulse.coverage.tracked_days}/{pulse.coverage.working_days} {t('timeEntries.pulse.workingDays')}
              </span>
              <span className="block">{t('timeEntries.pulse.coverageCaption')}</span>
            </>
          }
          icon={
            <CalendarCheck2 aria-hidden="true" className={cn('size-3.5 shrink-0', TIME_ENTRY_KPI_TONE_CLASSES.sky.icon)} />
          }
          label={t('timeEntries.pulse.coverage')}
          meterPercent={pulse.coverage.percentage}
          stripClassName={TIME_ENTRY_KPI_TONE_CLASSES.sky.strip}
          value={`${pulse.coverage.percentage}%`}
        />

        <TimeEntryStatTile
          hint={
            <span className="flex flex-wrap items-center gap-1">
              {primaryCluster ? (
                <TimeEntriesClusterBadges minutes={primaryCluster.minutes} percentage={primaryCluster.percentage} />
              ) : null}
              {pulse.other_clusters.length > 0 ? (
                <TimeEntriesOtherClustersPopover clusters={pulse.other_clusters} />
              ) : (
                <span>{t('timeEntries.pulse.primaryCluster')}</span>
              )}
            </span>
          }
          icon={
            <span
              className={cn(
                'inline-flex size-4 shrink-0 items-center justify-center rounded-full text-white',
                swatch ?? 'bg-muted text-muted-foreground',
              )}
            >
              <DynamicIcon className="size-2.5" name={primaryCluster?.task_type.icon} />
            </span>
          }
          label={t('timeEntries.pulse.primaryClusterLabel')}
          stripClassName={swatch ?? 'bg-muted'}
          value={primaryCluster?.task_type.name ?? t('timeEntries.pulse.noData')}
        />
      </div>
    </TimeEntryPanelCard>
  )
}
