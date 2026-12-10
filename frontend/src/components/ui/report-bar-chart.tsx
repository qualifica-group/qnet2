import * as React from "react"

import { Card, CardContent } from "@/components/ui/card"
import { ChartHeading, type ChartHeadline } from "@/components/ui/chart-highlight"
import { Skeleton } from "@/components/ui/skeleton"
import { cn } from "@/lib/utils"

export interface ReportBarChartPoint {
  label: string
  value: number
}

export interface ReportBarChartProps {
  title: string
  points: ReportBarChartPoint[]
  formatValue?: (value: number) => string
  /** Discreet placeholder shown when `points` is empty. Pass a translated string. */
  emptyLabel?: string
  /** Fractional ticks on the value axis; off by default because most series are counts. */
  allowDecimals?: boolean
  /** CSS color of the bars; defaults to `--chart-1`. */
  color?: string
  /** Display formatter of a 0..1 share; when given, every bar is announced with its share of the total. */
  formatShare?: (value: number) => string
  /** Long category names are shortened on the right with an ellipsis (full name in the tooltip) and the chart grows with the number of bars so every one keeps its label. Off by default. */
  fitLabels?: boolean
  /** With `fitLabels`: label shown on the axis for a category (e.g. without a prefix); the tooltip and the readout keep the full name. */
  formatLabel?: (label: string) => string
  /** The key figure of the chart, in evidence next to the title. */
  headline?: ChartHeadline
  /** The bar under the pointer or the keyboard focus is read out and the others recede. Off by default. */
  highlight?: boolean
  /** Bars grow in on mount (off with the reduced-movement preference). Off by default. */
  animated?: boolean
  className?: string
}

/**
 * Charting library boundary (spec 0107 D-7): `recharts` is imported ONLY by
 * `report-bar-chart-impl`, code-split here so it never lands in the initial
 * page chunk — same discipline `components/ui/stat-chart.tsx` already
 * enforces for its own lazy `AreaChart` (spec 0026 AC-013).
 */
const ReportBarChartImpl = React.lazy(() => import("@/components/ui/report-bar-chart-impl"))

/** Horizontal bar chart (lazy), for series whose labels are category/person names. Composes `Card`. */
function ReportBarChart({
  title,
  points,
  formatValue,
  emptyLabel = "—",
  allowDecimals = false,
  color,
  formatShare,
  fitLabels = false,
  formatLabel,
  headline,
  highlight = false,
  animated = false,
  className,
}: ReportBarChartProps) {
  return (
    <Card className={cn("gap-2 py-3", className)}>
      <CardContent className="flex flex-col gap-2 px-3">
        <ChartHeading title={title} headline={headline} />
        {points.length === 0 ? (
          <p className="text-xs text-muted-foreground">{emptyLabel}</p>
        ) : (
          <React.Suspense fallback={<Skeleton className="h-48 w-full sm:h-64" />}>
            <ReportBarChartImpl
              title={title}
              points={points}
              formatValue={formatValue}
              allowDecimals={allowDecimals}
              color={color}
              formatShare={formatShare}
              fitLabels={fitLabels}
              formatLabel={formatLabel}
              highlight={highlight}
              animated={animated}
            />
          </React.Suspense>
        )}
      </CardContent>
    </Card>
  )
}

export { ReportBarChart }
