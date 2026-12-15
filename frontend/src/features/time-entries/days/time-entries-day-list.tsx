/**
 * Day list section of the dashboard (spec 0122 D-1/AC-035): sorting control,
 * empty state, skeleton, the period table with every loaded day grouped under
 * its header row (user request 2026-12-14), and the infinite-scroll sentinel. Purely presentational — the caller (MT-F7's page)
 * owns the `useTimeEntriesDays` query and passes its result down, the same
 * split `features/notifications/notification-list.tsx` already uses.
 */

import { useEffect, useRef } from 'react'
import { useTranslation } from 'react-i18next'
import { ChevronsDownUp, ChevronsUpDown } from 'lucide-react'
import { Button } from '@/components/ui/button'
import {
  TimeEntriesPeriodTable,
  TimeEntriesPeriodTableSkeleton,
} from '@/features/time-entries/days/time-entries-period-table'
import { TimeEntriesSortingDialog } from '@/features/time-entries/days/time-entries-sorting-dialog'
import { useDayCollapse } from '@/features/time-entries/days/use-day-collapse'
import type { DaySummary, TimeEntriesSortBy } from '@/features/time-entries/types'

/** Distance (px) before the sentinel reaching the viewport that triggers the next page. */
const INFINITE_SCROLL_ROOT_MARGIN = '120px'

interface TimeEntriesDayListProps {
  days: DaySummary[]
  isLoading: boolean
  isError: boolean
  hasNextPage: boolean
  isFetchingNextPage: boolean
  onLoadMore: () => void
  sortBy: TimeEntriesSortBy
  sortDirection: 'asc' | 'desc'
  onSortChange: (sortBy: TimeEntriesSortBy, sortDirection: 'asc' | 'desc') => void
  /** `meta.can_write` of the loaded list (D-8): selected user is self, or the actor has `manageAll`. */
  canWrite: boolean
  /** `meta.can_view_cost` (spec 0460 D-4). */
  canViewCost: boolean
  /** The dashboard's selected user (D-8), forwarded to every day note's payload. */
  selectedUserId?: number
  onEditEntry: (entryId: number) => void
  onCreateForDate: (date: string) => void
}

export function TimeEntriesDayList({
  days,
  isLoading,
  isError,
  hasNextPage,
  isFetchingNextPage,
  onLoadMore,
  sortBy,
  sortDirection,
  onSortChange,
  canWrite,
  canViewCost,
  selectedUserId,
  onEditEntry,
  onCreateForDate,
}: TimeEntriesDayListProps) {
  const { t } = useTranslation()
  const sentinelRef = useRef<HTMLDivElement>(null)
  const { collapsedDates, isAllCollapsed, toggleDay, toggleAll } = useDayCollapse(days)
  const toggleAllLabel = isAllCollapsed ? t('timeEntries.dayCard.expandAll') : t('timeEntries.dayCard.collapseAll')

  // Loads the next page once the bottom sentinel scrolls into the viewport
  // (page-level scroll, hence `root: null`), same convention as
  // `notification-list.tsx`'s panel-scoped observer.
  useEffect(() => {
    const sentinel = sentinelRef.current
    if (!sentinel || !hasNextPage) {
      return
    }

    const observer = new IntersectionObserver(
      (entries) => {
        if (entries[0]?.isIntersecting && hasNextPage && !isFetchingNextPage) {
          onLoadMore()
        }
      },
      { root: null, rootMargin: INFINITE_SCROLL_ROOT_MARGIN },
    )
    observer.observe(sentinel)

    return () => observer.disconnect()
  }, [hasNextPage, isFetchingNextPage, onLoadMore])

  return (
    <div className="space-y-4">
      <div className="flex justify-end gap-2">
        {days.length > 0 ? (
          <Button className="gap-1.5" onClick={toggleAll} size="sm" type="button" variant="outline">
            {isAllCollapsed ? (
              <ChevronsUpDown aria-hidden="true" className="size-3.5" />
            ) : (
              <ChevronsDownUp aria-hidden="true" className="size-3.5" />
            )}
            {toggleAllLabel}
          </Button>
        ) : null}
        <TimeEntriesSortingDialog onChange={onSortChange} sortBy={sortBy} sortDirection={sortDirection} />
      </div>

      {isLoading ? <TimeEntriesPeriodTableSkeleton /> : null}

      {!isLoading && isError ? (
        <p className="rounded-2xl border border-border bg-card px-4 py-8 text-center text-sm text-muted-foreground">
          {t('timeEntries.page.loadError')}
        </p>
      ) : null}

      {!isLoading && !isError && days.length === 0 ? (
        <p className="rounded-2xl border border-border bg-card px-4 py-8 text-center text-sm text-muted-foreground">
          {t('timeEntries.dayCard.noEntries')}
        </p>
      ) : null}

      {!isLoading && !isError && days.length > 0 ? (
        <div className="space-y-4">
          <TimeEntriesPeriodTable
            canViewCost={canViewCost}
            canWrite={canWrite}
            collapsedDates={collapsedDates}
            days={days}
            onCreateForDate={onCreateForDate}
            onEditEntry={onEditEntry}
            onToggleDay={toggleDay}
            selectedUserId={selectedUserId}
          />
          {hasNextPage ? (
            <div ref={sentinelRef}>{isFetchingNextPage ? <TimeEntriesPeriodTableSkeleton /> : null}</div>
          ) : null}
        </div>
      ) : null}
    </div>
  )
}
