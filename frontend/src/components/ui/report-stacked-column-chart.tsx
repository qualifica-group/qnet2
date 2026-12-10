import * as React from "react"

import { Card, CardContent } from "@/components/ui/card"
import { Skeleton } from "@/components/ui/skeleton"
import { cn } from "@/lib/utils"

export interface ReportStackedColumnSeries {
  key: string
  label: string
  /** One value per category, same order as `categories`. */
  values: number[]
  /** CSS color; defaults to the `--chart-N` slot of the series position. */
  color?: string
}

export interface ReportStackedColumnChartProps {
  title: string
  /** Category labels (already translated by the caller), one column each. */
  categories: string[]
  series: ReportStackedColumnSeries[]
  formatValue?: (value: number) => string
  /** Discreet placeholder shown when there are no categories or no series. Pass a translated string. */
  emptyLabel?: string
  className?: string
}

/**
 * Charting library boundary: `recharts` is imported ONLY by `report-stacked-column-chart-impl`,
 * code-split here so it never lands in the initial page chunk (same as `report-bar-chart.tsx`).
 */
const ReportStackedColumnChartImpl = React.lazy(() => import("@/components/ui/report-stacked-column-chart-impl"))

/** Columns stacked by series, one per category (lazy). Composes `Card`. */
function ReportStackedColumnChart({
  title,
  categories,
  series,
  formatValue,
  emptyLabel = "—",
  className,
}: ReportStackedColumnChartProps) {
  const isEmpty = categories.length === 0 || series.length === 0

  return (
    <Card className={cn("gap-2 py-3", className)}>
      <CardContent className="flex flex-col gap-2 px-3">
        <h3 className="truncate text-xs font-medium text-muted-foreground">{title}</h3>
        {isEmpty ? (
          <p className="text-xs text-muted-foreground">{emptyLabel}</p>
        ) : (
          <React.Suspense fallback={<Skeleton className="h-48 w-full sm:h-64" />}>
            <ReportStackedColumnChartImpl title={title} categories={categories} series={series} formatValue={formatValue} />
          </React.Suspense>
        )}
      </CardContent>
    </Card>
  )
}

export { ReportStackedColumnChart }
