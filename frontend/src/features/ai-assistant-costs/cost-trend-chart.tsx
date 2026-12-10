import { dimStyle, OPEN_EASING, PRIMARY_SERIES_COLOR, useChartEntrance, useHighlight } from './chart-motion'
import { niceScale, percentOf } from './chart-scale'
import { CostChartCard, ValuePlot } from './cost-chart-card'

export interface CostTrendSeries {
  key: string
  label: string
  /** One value per category. */
  values: number[]
}

interface CostTrendChartProps {
  title: string
  categories: string[]
  /** The first series is the cost itself (line with a marker per category); the second one is the dashed reference line. */
  series: [CostTrendSeries, CostTrendSeries]
  totalLabel: string
  emptyLabel: string
  formatValue: (value: number) => string
}

const REVEAL_DURATION_MS = 700
const REVEAL_BLEED = '-8px'
const REFERENCE_DASH = '4 3'
const REFERENCE_COLOR = 'var(--muted-foreground)'
const ACTIVE_MARKER_SCALE = 1.5

/** Position of the point of a category along the plot width, 0..100. */
const centerOf = (index: number, count: number) => ((index + 0.5) / count) * 100

/** Cost over time: a line with one marker per day and a dashed reference line; the day under the pointer or the focus is read out and the others recede. */
export function CostTrendChart({ title, categories, series, totalLabel, emptyLabel, formatValue }: CostTrendChartProps) {
  const entrance = useChartEntrance()
  const { activeKey, stateOf, bind } = useHighlight(categories.map((_, index) => String(index)))
  const [main, reference] = series
  const scale = niceScale(Math.max(0, ...main.values, ...reference.values))
  const total = main.values.reduce((sum, value) => sum + value, 0)
  const describe = (index: number) => `${categories[index]}: ${main.label} ${formatValue(main.values[index])}, ${reference.label} ${formatValue(reference.values[index])}`
  const activeIndex = activeKey === null ? -1 : Number(activeKey)
  const pathOf = (values: number[]) => values.map((value, index) => `${index === 0 ? 'M' : 'L'}${centerOf(index, values.length)} ${100 - percentOf(value, scale)}`).join(' ')

  if (categories.length === 0) {
    return (
      <CostChartCard title={title}>
        <p className="text-xs text-muted-foreground">{emptyLabel}</p>
      </CostChartCard>
    )
  }

  return (
    <CostChartCard
      title={title}
      headline={{ label: totalLabel, value: formatValue(total) }}
      status={activeIndex >= 0 ? describe(activeIndex) : ''}
      legend={[
        { key: main.key, label: main.label, color: PRIMARY_SERIES_COLOR },
        { key: reference.key, label: reference.label, color: REFERENCE_COLOR, dashed: true },
      ]}
    >
      <ValuePlot scale={scale} formatValue={formatValue} categories={categories}>
        <div
          role="group"
          aria-label={title}
          className="absolute inset-0"
          style={
            entrance.animate
              ? { clipPath: entrance.opened ? `inset(${REVEAL_BLEED})` : `inset(${REVEAL_BLEED} 100% ${REVEAL_BLEED} ${REVEAL_BLEED})`, transition: `clip-path ${REVEAL_DURATION_MS}ms ${OPEN_EASING}` }
              : undefined
          }
        >
          <svg aria-hidden viewBox="0 0 100 100" preserveAspectRatio="none" className="pointer-events-none absolute inset-0 h-full w-full overflow-visible">
            <path d={pathOf(reference.values)} fill="none" stroke={REFERENCE_COLOR} strokeWidth={1.5} strokeDasharray={REFERENCE_DASH} vectorEffect="non-scaling-stroke" />
            <path d={pathOf(main.values)} fill="none" stroke={PRIMARY_SERIES_COLOR} strokeWidth={2} strokeLinejoin="round" vectorEffect="non-scaling-stroke" />
          </svg>
          <div className="absolute inset-0 flex">
            {categories.map((category, index) => {
              const state = stateOf(String(index))

              return (
                <div
                  key={category}
                  role="img"
                  aria-label={describe(index)}
                  data-state={state}
                  className="relative h-full min-w-0 flex-1 rounded-sm outline-none focus-visible:ring-2 focus-visible:ring-ring data-[state=active]:bg-muted"
                  {...bind(String(index))}
                >
                  <span
                    aria-hidden
                    className="absolute left-1/2 size-2 rounded-full ring-2 ring-card"
                    style={{
                      bottom: `${percentOf(main.values[index], scale)}%`,
                      backgroundColor: PRIMARY_SERIES_COLOR,
                      transform: `translate(-50%, 50%) scale(${state === 'active' ? ACTIVE_MARKER_SCALE : 1})`,
                      ...dimStyle(state, entrance.animate),
                    }}
                  />
                  {state === 'active' ? (
                    <span aria-hidden className="absolute left-1/2 size-1.5 rounded-full border-2 border-muted-foreground bg-card" style={{ bottom: `${percentOf(reference.values[index], scale)}%`, transform: 'translate(-50%, 50%)' }} />
                  ) : null}
                </div>
              )
            })}
          </div>
        </div>
      </ValuePlot>
    </CostChartCard>
  )
}
