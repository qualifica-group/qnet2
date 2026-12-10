import { dimStyle, growStyle, useChartEntrance, useHighlight } from './chart-motion'
import { niceScale, percentOf } from './chart-scale'
import { CostChartCard, ValuePlot } from './cost-chart-card'

export interface CostColumnSeries {
  key: string
  label: string
  /** One value per category. */
  values: number[]
  /** CSS color of the segment. */
  color: string
}

interface CostColumnsChartProps {
  title: string
  categories: string[]
  series: CostColumnSeries[]
  totalLabel: string
  emptyLabel: string
  formatValue: (value: number) => string
}

const COLUMN_MAX_WIDTH = 'max-w-5'

/** Columns stacked by series, one per category; the column under the pointer or the focus is read out and the others recede. */
export function CostColumnsChart({ title, categories, series, totalLabel, emptyLabel, formatValue }: CostColumnsChartProps) {
  const entrance = useChartEntrance()
  const { activeKey, stateOf, bind } = useHighlight(categories.map((_, index) => String(index)))
  const columnTotals = categories.map((_, index) => series.reduce((sum, item) => sum + item.values[index], 0))
  const scale = niceScale(Math.max(0, ...columnTotals), true)
  const describe = (index: number) => `${categories[index]}: ${series.map((item) => `${item.label} ${formatValue(item.values[index])}`).join(', ')}`
  const activeIndex = activeKey === null ? -1 : Number(activeKey)

  if (categories.length === 0 || series.length === 0) {
    return (
      <CostChartCard title={title}>
        <p className="text-xs text-muted-foreground">{emptyLabel}</p>
      </CostChartCard>
    )
  }

  return (
    <CostChartCard
      title={title}
      headline={{ label: totalLabel, value: formatValue(columnTotals.reduce((sum, value) => sum + value, 0)) }}
      status={activeIndex >= 0 ? describe(activeIndex) : ''}
      legend={series.map(({ key, label, color }) => ({ key, label, color }))}
    >
      <ValuePlot scale={scale} formatValue={formatValue} categories={categories}>
        <div role="group" aria-label={title} className="absolute inset-0 flex">
          {categories.map((category, index) => {
            const state = stateOf(String(index))

            return (
              <div
                key={category}
                role="img"
                aria-label={describe(index)}
                data-state={state}
                className="flex h-full min-w-0 flex-1 items-end justify-center rounded-sm outline-none focus-visible:ring-2 focus-visible:ring-ring data-[state=active]:bg-muted"
                style={dimStyle(state, entrance.animate)}
                {...bind(String(index))}
              >
                <div
                  className={`flex w-[70%] ${COLUMN_MAX_WIDTH} flex-col-reverse gap-0.5 overflow-hidden rounded-t-[4px]`}
                  style={{ height: `${percentOf(columnTotals[index], scale)}%`, ...growStyle('y', 'bottom', entrance, index, categories.length) }}
                >
                  {series.map((item) =>
                    item.values[index] > 0 ? <div key={item.key} data-segment={item.key} style={{ flexGrow: item.values[index], flexBasis: 0, backgroundColor: item.color }} /> : null,
                  )}
                </div>
              </div>
            )
          })}
        </div>
      </ValuePlot>
    </CostChartCard>
  )
}
