/**
 * Compact stat tile shared by "Panoramica" and "Polso operativo" (redesigned
 * on user request 2026-12-15 to match the day header): coloured left strip,
 * small icon, value, optional slim meter and hint.
 */

import type { ReactNode } from 'react'
import { Skeleton } from '@/components/ui/skeleton'
import { cn } from '@/lib/utils'

interface TimeEntryStatTileProps {
  label: string
  icon: ReactNode
  value: ReactNode
  hint?: ReactNode
  /** Background class of the left strip, reused by the meter fill. */
  stripClassName: string
  /** 0-100: draws the slim meter under the value. */
  meterPercent?: number
}

export function TimeEntryStatTile({ label, icon, value, hint, stripClassName, meterPercent }: TimeEntryStatTileProps) {
  return (
    <div className="relative flex min-w-0 flex-col gap-1 overflow-hidden rounded-md border bg-muted/20 py-1.5 pr-2.5 pl-3.5">
      <span aria-hidden="true" className={cn('absolute inset-y-0 left-0 w-1', stripClassName)} />
      <div className="flex min-w-0 items-center gap-1.5 text-[11px] leading-tight font-medium text-muted-foreground">
        {icon}
        <span>{label}</span>
      </div>
      <div className="text-base leading-tight font-semibold break-words tabular-nums">{value}</div>
      {meterPercent !== undefined ? (
        <div aria-hidden="true" className="h-1 w-full overflow-hidden rounded-full bg-muted/70">
          <div
            className={cn('h-full rounded-full', stripClassName)}
            style={{ width: `${Math.min(100, Math.max(0, meterPercent))}%` }}
          />
        </div>
      ) : null}
      {hint ? <div className="text-[11px] leading-snug break-words text-muted-foreground">{hint}</div> : null}
    </div>
  )
}

export function TimeEntryStatTileSkeleton() {
  return (
    <div className="flex min-w-0 flex-col gap-1.5 rounded-md border bg-muted/20 px-2.5 py-1.5">
      <Skeleton className="h-3 w-20" />
      <Skeleton className="h-4 w-16" />
      <Skeleton className="h-3 w-24" />
    </div>
  )
}
