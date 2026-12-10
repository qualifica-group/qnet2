import * as React from "react"

import { Card, CardContent } from "@/components/ui/card"
import { ChartHeading, type ChartHeadline } from "@/components/ui/chart-highlight"
import { Skeleton } from "@/components/ui/skeleton"
import { cn } from "@/lib/utils"

export interface TrendLineSeries {
  key: string
  label: string
  /** One value per month, same order as `months`; `null` leaves a gap in the line. */
  values: (number | null)[]
  /** CSS color of the line; defaults to the `--chart-N` slot of the series position. */
  color?: string
  /** A reference line: dashed, thinner, no marker per point. */
  dashed?: boolean
}

export interface TrendLineChartProps {
  title: string
  /** Category labels (already translated by the caller), one per point. */
  months: string[]
  series: TrendLineSeries[]
  formatValue?: (value: number) => string
  /** Discreet placeholder shown when there are no series or no months. Pass a translated string. */
  emptyLabel?: string
  /** The key figure of the chart, in evidence next to the title. */
  headline?: ChartHeadline
  /** The category under the pointer or the keyboard focus is read out and the other markers recede. Off by default. */
  highlight?: boolean
  /** The lines are drawn in on mount (off with the reduced-movement preference). Off by default. */
  animated?: boolean
  className?: string
  /** Tag of the title, so the chart nests under the heading of the section hosting it. */
  headingLevel?: 2 | 3 | 4
}

/**
 * Charting library boundary (spec 0270 D-12): `recharts` is imported ONLY by
 * `trend-line-chart-impl`, code-split here so it never lands in the initial
 * page chunk, same discipline as `comparison-bar-chart.tsx`.
 */
const TrendLineChartImpl = React.lazy(() => import("@/components/ui/trend-line-chart-impl"))

/** Multi-series line chart over a time axis (lazy). Composes `Card`. */
function TrendLineChart({
  title,
  months,
  series,
  formatValue,
  emptyLabel = "—",
  headline,
  highlight = false,
  animated = false,
  className,
  headingLevel = 3,
}: TrendLineChartProps) {
  const isEmpty = series.length === 0 || months.length === 0

  return (
    <Card className={cn("gap-2 py-3", className)}>
      <CardContent className="flex flex-col gap-2 px-3">
        <ChartHeading title={title} headline={headline} as={`h${headingLevel}`} />
        {isEmpty ? (
          <p className="text-xs text-muted-foreground">{emptyLabel}</p>
        ) : (
          <React.Suspense fallback={<Skeleton className="h-48 w-full sm:h-64" />}>
            <TrendLineChartImpl
              title={title}
              months={months}
              series={series}
              formatValue={formatValue}
              highlight={highlight}
              animated={animated}
            />
          </React.Suspense>
        )}
      </CardContent>
    </Card>
  )
}

export { TrendLineChart }
