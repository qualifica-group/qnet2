/**
 * "Periodo" card (spec 0122 D-13, AC-032/AC-033/AC-039): header + filters
 * trigger + export menu, active filter chips, prev/next/preset/custom-range
 * navigation, and an optional footer slot (the view switch, D-10). Entirely
 * driven by the `useTimeEntriesFilters` result passed in via `filters` and
 * the list request's `meta` — no state of its own besides the drawer's own
 * open flag. Compact shell shared with Panoramica/Polso (user request
 * 2026-12-15): title row with filters/export, one navigation row, chips, the
 * view switch in the tinted footer.
 */

import { useMemo, useState, type ReactNode } from 'react'
import { useTranslation } from 'react-i18next'
import { Filter } from 'lucide-react'
import { Badge } from '@/components/ui/badge'
import { Button } from '@/components/ui/button'
import { Skeleton } from '@/components/ui/skeleton'
import { TimeEntriesExportMenu } from '@/features/time-entries/dashboard/time-entries-export-menu'
import { TimeEntriesFilterChipsBar } from '@/features/time-entries/dashboard/time-entries-filter-chips-bar'
import { TimeEntriesFiltersDrawer } from '@/features/time-entries/dashboard/time-entries-filters-drawer'
import { TimeEntriesPeriodNav } from '@/features/time-entries/dashboard/time-entries-period-nav'
import { TimeEntryPanelCard } from '@/features/time-entries/dashboard/time-entry-panel-card'
import { buildTimeEntriesFilterParams, countActiveTimeEntriesFilters } from '@/features/time-entries/time-entries-filters'
import type { UseTimeEntriesFiltersResult } from '@/features/time-entries/use-time-entries-filters'
import type { TimeEntriesListMeta } from '@/features/time-entries/types'

interface TimeEntriesPeriodCardProps {
  filters: UseTimeEntriesFiltersResult
  meta?: TimeEntriesListMeta | null
  isLoading?: boolean
  footerSlot?: ReactNode
  className?: string
}

export function TimeEntriesPeriodCard({ filters, meta, isLoading = false, footerSlot, className }: TimeEntriesPeriodCardProps) {
  const { t } = useTranslation()
  const [drawerOpen, setDrawerOpen] = useState(false)

  const filterParams = useMemo(() => buildTimeEntriesFilterParams(filters.filters), [filters.filters])
  const activeFiltersCount = countActiveTimeEntriesFilters(filters.filters)

  const actions = isLoading ? (
    <>
      <Skeleton className="size-7 rounded-md" />
      <Skeleton className="size-7 rounded-md" />
    </>
  ) : (
    <>
      <Button
        aria-label={t('timeEntries.filters.title')}
        type="button"
        variant="outline"
        size="icon-sm"
        className="relative size-7 bg-card"
        onClick={() => setDrawerOpen(true)}
      >
        <Filter className="size-3.5" aria-hidden="true" />
        {activeFiltersCount > 0 ? (
          <Badge
            variant="default"
            className="absolute -top-1.5 -right-1.5 h-4 min-w-4 justify-center rounded-full px-1 text-[10px]"
          >
            {activeFiltersCount}
          </Badge>
        ) : null}
      </Button>
      <TimeEntriesExportMenu
        canExport={meta?.can_export ?? false}
        canExportMonthly={meta?.can_export_monthly ?? false}
        canExportActiveUsers={meta?.can_export_active_users ?? false}
        filteredParams={filterParams}
        defaultUserId={meta?.selected_user?.id ?? null}
        anchorDate={filters.anchorDate}
      />
    </>
  )

  return (
    <TimeEntryPanelCard
      actions={actions}
      className={className}
      footer={isLoading ? null : footerSlot}
      subtitle={t('timeEntries.period.cardDescription')}
      title={t('timeEntries.period.cardTitle')}
    >
      {isLoading ? (
        <div className="flex flex-wrap items-center gap-2">
          <Skeleton className="h-7 w-16 rounded-md" />
          <Skeleton className="h-7 w-52 rounded-md" />
          <Skeleton className="h-7 w-16 rounded-md" />
          <Skeleton className="ml-auto h-7 w-72 rounded-md" />
        </div>
      ) : (
        <div className="space-y-2">
          <TimeEntriesPeriodNav
            navigationUnit={filters.navigationUnit}
            anchorDate={filters.anchorDate}
            dateFrom={filterParams.date_from}
            dateTo={filterParams.date_to}
            onSelectPreset={filters.selectPeriodPreset}
            onNavigatePrevious={filters.goToPreviousPeriod}
            onNavigateNext={filters.goToNextPeriod}
            onNavigateToday={filters.goToToday}
            onCustomDateRangeChange={({ from, to }) => filters.setCustomDateRange(from, to)}
          />
          <TimeEntriesFilterChipsBar
            filters={filters.filters}
            onRemoveChip={filters.removeFilterChip}
            onReset={filters.resetFilters}
          />
        </div>
      )}

      <TimeEntriesFiltersDrawer
        open={drawerOpen}
        onOpenChange={setDrawerOpen}
        filters={filters.filters}
        onFiltersChange={filters.setFilters}
        onReset={filters.resetFilters}
        canFilterUsers={meta?.can_filter_users ?? false}
      />
    </TimeEntryPanelCard>
  )
}
