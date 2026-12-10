import * as React from "react"

import { Card, CardContent } from "@/components/ui/card"
import { ChartHeading } from "@/components/ui/chart-highlight"
import type { ReportRoseChartPoint } from "@/components/ui/report-rose-chart-data"
import { Skeleton } from "@/components/ui/skeleton"
import { cn } from "@/lib/utils"

export interface ReportRoseChartProps {
  title: string
  /** One petal per point; the points past `maxPetals` fold into one "Others" petal. */
  points: ReportRoseChartPoint[]
  formatValue?: (value: number) => string
  /** Display formatter of a 0..1 share; the interface locale's percent by default. */
  formatShare?: (value: number) => string
  /** Label of the total, in the middle of the rose and in the heading. */
  totalLabel: string
  /** Label of the folded petal. */
  othersLabel: string
  /** Legend: the filled petals. */
  currentLabel: string
  /** Legend and announcement: the dashed contour. */
  previousLabel: string
  /** Discreet placeholder shown when there is nothing to draw. Pass a translated string. */
  emptyLabel?: string
  /** CSS color of the petals; defaults to `--chart-1`. */
  color?: string
  /** Most petals before the smallest fold into "Others". */
  maxPetals?: number
  /** Petals open from the center on mount (off with the reduced-movement preference). Off by default. */
  animated?: boolean
  className?: string
}

/**
 * Charting library boundary: `recharts` is imported ONLY by `report-rose-chart-impl`,
 * code-split here so it never lands in the initial page chunk (same as `report-radar-chart.tsx`).
 */
const ReportRoseChartImpl = React.lazy(() => import("@/components/ui/report-rose-chart-impl"))

/** Nightingale rose: petal area is the value, color intensity the share, the dashed contour the previous period (lazy). Composes `Card`. */
function ReportRoseChart({ emptyLabel = "—", className, ...chart }: ReportRoseChartProps) {
  const isEmpty = chart.points.every((point) => point.value <= 0 && (point.previousValue ?? 0) <= 0)

  return (
    <Card className={cn("gap-2 py-3", className)}>
      <CardContent className="flex flex-col gap-2 px-3">
        <ChartHeading title={chart.title} />
        {isEmpty ? (
          <p className="text-xs text-muted-foreground">{emptyLabel}</p>
        ) : (
          <React.Suspense fallback={<Skeleton className="h-64 w-full" />}>
            <ReportRoseChartImpl {...chart} />
          </React.Suspense>
        )}
      </CardContent>
    </Card>
  )
}

export { ReportRoseChart }
