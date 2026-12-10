import { dimStyle, growStyle, PRIMARY_SERIES_COLOR, useChartEntrance, useHighlight } from './chart-motion'
import { CostChartCard } from './cost-chart-card'

export interface CostBarPoint {
  label: string
  value: number
}

interface CostBarsChartProps {
  title: string
  points: CostBarPoint[]
  totalLabel: string
  emptyLabel: string
  formatValue: (value: number) => string
  /** Display formatter of a 0..1 share. */
  formatShare: (value: number) => string
}

/** One horizontal bar per label with its amount at the end; the bar under the pointer or the focus is read out and the others recede. */
export function CostBarsChart({ title, points, totalLabel, emptyLabel, formatValue, formatShare }: CostBarsChartProps) {
  const entrance = useChartEntrance()
  const { activeKey, stateOf, bind } = useHighlight(points.map((_, index) => String(index)))
  const total = points.reduce((sum, point) => sum + point.value, 0)
  const largest = Math.max(0, ...points.map((point) => point.value))
  const shareOf = (point: CostBarPoint) => (total > 0 ? point.value / total : 0)
  const describe = (point: CostBarPoint) => `${point.label}: ${formatValue(point.value)}, ${formatShare(shareOf(point))}`
  const active = activeKey === null ? undefined : points[Number(activeKey)]

  if (points.length === 0) {
    return (
      <CostChartCard title={title}>
        <p className="text-xs text-muted-foreground">{emptyLabel}</p>
      </CostChartCard>
    )
  }

  return (
    <CostChartCard title={title} headline={{ label: totalLabel, value: formatValue(total) }} status={active ? describe(active) : ''}>
      <div role="group" aria-label={title} className="flex flex-col gap-0.5">
        {points.map((point, index) => {
          const state = stateOf(String(index))

          return (
            <div
              key={index}
              role="img"
              aria-label={describe(point)}
              data-state={state}
              className="flex items-center gap-2 rounded-sm px-1 py-1 outline-none focus-visible:ring-2 focus-visible:ring-ring data-[state=active]:bg-muted"
              style={dimStyle(state, entrance.animate)}
              {...bind(String(index))}
            >
              <span className="w-24 shrink-0 truncate text-xs text-muted-foreground sm:w-32" title={point.label}>
                {point.label}
              </span>
              <div className="h-3 min-w-0 flex-1">
                <div
                  className="h-full rounded-r-[4px]"
                  style={{ width: `${largest > 0 ? (point.value / largest) * 100 : 0}%`, backgroundColor: PRIMARY_SERIES_COLOR, ...growStyle('x', 'left', entrance, index, points.length) }}
                />
              </div>
              <span className="w-24 shrink-0 text-right text-xs tabular-nums text-foreground">{formatValue(point.value)}</span>
            </div>
          )
        })}
      </div>
    </CostChartCard>
  )
}
