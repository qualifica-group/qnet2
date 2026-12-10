import type { ReactNode } from 'react'

import { Card, CardContent } from '@/components/ui/card'
import { PRIMARY_SERIES_CLASS } from './chart-motion'
import { percentOf, type ValueScale } from './chart-scale'

export interface CostChartLegendItem {
  key: string
  label: string
  /** Any CSS color; for the dashed entry it is the color of the dash. */
  color: string
  dashed?: boolean
}

interface CostChartCardProps {
  title: string
  /** The key figure of the chart, in evidence next to the title. */
  headline?: { label: string; value: string }
  /** What the highlighted element says, announced politely; empty while nothing is highlighted. Omitted for an empty chart. */
  status?: string
  legend?: CostChartLegendItem[]
  children: ReactNode
}

/** Frame of the cost charts: title, key figure, the chart, the line that reads out the highlighted element, the legend. */
export function CostChartCard({ title, headline, status, legend = [], children }: CostChartCardProps) {
  return (
    <Card className="gap-2 py-3">
      <CardContent className={`flex flex-col gap-2 px-3 ${PRIMARY_SERIES_CLASS}`}>
        <div className="flex items-baseline justify-between gap-2">
          <h3 className="truncate text-xs font-medium text-muted-foreground">{title}</h3>
          {headline ? (
            <p className="shrink-0 text-sm font-semibold tabular-nums text-foreground">
              <span className="mr-1 text-xs font-normal text-muted-foreground">{headline.label}</span>
              <span>{headline.value}</span>
            </p>
          ) : null}
        </div>
        {children}
        {status === undefined ? null : (
          <p role="status" className="min-h-4 text-center text-xs text-foreground">
            {status}
          </p>
        )}
        {legend.length > 1 ? (
          <ul className="flex flex-wrap items-center justify-center gap-x-4 gap-y-1 text-xs text-muted-foreground">
            {legend.map((item) => (
              <li key={item.key} className="flex items-center gap-1.5">
                {item.dashed ? (
                  <span aria-hidden className="h-0 w-4 border-t border-dashed" style={{ borderColor: item.color }} />
                ) : (
                  <span aria-hidden className="size-2.5 rounded-sm" style={{ backgroundColor: item.color }} />
                )}
                {item.label}
              </li>
            ))}
          </ul>
        ) : null}
      </CardContent>
    </Card>
  )
}

/** Longest run of x labels that stays readable on a phone. */
const MAX_X_LABELS = 5

interface ValuePlotProps {
  scale: ValueScale
  formatValue: (value: number) => string
  categories: string[]
  children: ReactNode
}

/** Value axis with its grid on the left, the categories under the plot; the children fill the plot area. */
export function ValuePlot({ scale, formatValue, categories, children }: ValuePlotProps) {
  const labelEvery = Math.ceil(categories.length / MAX_X_LABELS)

  return (
    <div className="flex gap-1 pt-1.5 pr-3">
      <div aria-hidden className="relative h-48 w-16 shrink-0 sm:h-56">
        {scale.ticks.map((tick) => (
          <span key={tick} className="absolute right-0 translate-y-1/2 text-[10px] tabular-nums text-muted-foreground" style={{ bottom: `${percentOf(tick, scale)}%` }}>
            {formatValue(tick)}
          </span>
        ))}
      </div>
      <div className="flex min-w-0 flex-1 flex-col gap-1">
        <div className="relative h-48 sm:h-56">
          {scale.ticks.map((tick) => (
            <div key={tick} aria-hidden className="absolute inset-x-0 border-t border-border" style={{ bottom: `${percentOf(tick, scale)}%` }} />
          ))}
          {children}
        </div>
        <div aria-hidden className="relative h-3">
          {categories.map((category, index) =>
            index % labelEvery === 0 ? (
              <span key={category} className="absolute -translate-x-1/2 whitespace-nowrap text-[10px] text-muted-foreground" style={{ left: `${((index + 0.5) / categories.length) * 100}%` }}>
                {category}
              </span>
            ) : null,
          )}
        </div>
      </div>
    </div>
  )
}
