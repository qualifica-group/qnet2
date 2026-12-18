/**
 * Loading placeholder of the team view (spec 0122 D-10), shaped like what it
 * stands for: the toolbar row, then the team table frame (user request
 * 2026-12-15).
 */

import { Skeleton } from '@/components/ui/skeleton'
import { TEAM_GRID_FRAME_CLASS } from '@/features/time-entries/team/team-grid'

const SKELETON_ROWS = 6

export function TeamPulseSkeleton() {
  return (
    <div className="space-y-4">
      <div className="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div className="flex items-center gap-2">
          <Skeleton className="size-4 rounded" />
          <Skeleton className="h-4 w-28" />
        </div>
        <Skeleton className="h-8 w-full rounded-md sm:w-72" />
      </div>
      <div className={TEAM_GRID_FRAME_CLASS}>
        <div className="border-b border-border px-3 py-2.5">
          <Skeleton className="h-3.5 w-1/2" />
        </div>
        {Array.from({ length: SKELETON_ROWS }).map((_, index) => (
          <div className="flex items-center gap-3 border-b border-border/60 px-3 py-2 last:border-b-0" key={index}>
            <Skeleton className="size-6 rounded-full" />
            <Skeleton className="h-3.5 w-40" />
            <Skeleton className="ml-auto hidden h-3.5 w-1/3 sm:block" />
          </div>
        ))}
      </div>
    </div>
  )
}
