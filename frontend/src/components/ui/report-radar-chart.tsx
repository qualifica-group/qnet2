import * as React from "react"

import { Card, CardContent } from "@/components/ui/card"
import { Skeleton } from "@/components/ui/skeleton"
import { cn } from "@/lib/utils"

export interface ReportRadarChartPoint {
  label: string
  value: number
}

export interface ReportRadarChartProps {
  title: string
  /** One axis per point; at least three read as a radar, fewer still draw. */
  points: ReportRadarChartPoint[]
  formatValue?: (value: number) => string
  /** Discreet placeholder shown when `points` is empty. Pass a translated string. */
  emptyLabel?: string
  className?: string
}

/**
 * Charting library boundary: `recharts` is imported ONLY by `report-radar-chart-impl`,
 * code-split here so it never lands in the initial page chunk (same as `report-bar-chart.tsx`).
 */
const ReportRadarChartImpl = React.lazy(() => import("@/components/ui/report-radar-chart-impl"))

/** Radar of one value per category (lazy). Composes `Card`. */
function ReportRadarChart({ title, points, formatValue, emptyLabel = "—", className }: ReportRadarChartProps) {
  return (
    <Card className={cn("gap-2 py-3", className)}>
      <CardContent className="flex flex-col gap-2 px-3">
        <h3 className="truncate text-xs font-medium text-muted-foreground">{title}</h3>
        {points.length === 0 ? (
          <p className="text-xs text-muted-foreground">{emptyLabel}</p>
        ) : (
          <React.Suspense fallback={<Skeleton className="h-64 w-full" />}>
            <ReportRadarChartImpl title={title} points={points} formatValue={formatValue} />
          </React.Suspense>
        )}
      </CardContent>
    </Card>
  )
}

export { ReportRadarChart }
