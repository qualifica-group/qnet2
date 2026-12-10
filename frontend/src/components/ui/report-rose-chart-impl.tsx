import { Pie, PieChart, ResponsiveContainer, Sector, type PieSectorShapeProps } from "recharts"

import {
  CHART_DIMMED_OPACITY,
  CHART_ENTRANCE_DURATION_MS,
  CHART_HIGHLIGHT_TRANSITION,
  ChartReadout,
  useChartAnimation,
  useChartHighlight,
} from "@/components/ui/chart-highlight"
import type { ReportRoseChartProps } from "@/components/ui/report-rose-chart"
import { buildRosePetals, petalOuterRadius, ROSE_MAX_PETALS, type RosePetal } from "@/components/ui/report-rose-chart-data"
import { OTHERS_SERIES_COLOR } from "@/components/ui/stat-chart-tokens"

const SERIES_COLOR = "var(--chart-1)"
const INNER_RADIUS = "34%"
const OUTER_RADIUS = "92%"
/** Empty angle between two petals, in degrees. */
const PETAL_GAP_DEGREES = 2
/** How far the highlighted petal moves out from the center, in px. */
const DETACH_DISTANCE = 6
/** Fill intensity runs from this share of the series color (smallest share) to 100% (largest): the light end stays above 2:1 on the card. */
const MIN_INTENSITY_PERCENT = 60
const PREVIOUS_DASH = "3 2"
/** Clockwise from twelve o'clock. */
const START_ANGLE = 90
const END_ANGLE = -270

const defaultFormatValue = (value: number) => value.toLocaleString()
const defaultFormatShare = (value: number) => value.toLocaleString(undefined, { style: "percent", maximumFractionDigits: 1 })

/** Recharts-backed rose: a pie of equal slices whose radius is drawn per petal. Loaded lazily by `ReportRoseChart`: do not import it eagerly. */
export default function ReportRoseChartImpl({
  title,
  points,
  formatValue = defaultFormatValue,
  formatShare = defaultFormatShare,
  totalLabel,
  othersLabel,
  currentLabel,
  previousLabel,
  color = SERIES_COLOR,
  maxPetals = ROSE_MAX_PETALS,
  animated = false,
}: Omit<ReportRoseChartProps, "emptyLabel" | "className">) {
  const petals = buildRosePetals(points, othersLabel, maxPetals)
  const animate = useChartAnimation(animated)
  const highlight = useChartHighlight(petals.map((petal) => petal.key))
  const total = petals.reduce((sum, petal) => sum + petal.value, 0)
  const largest = Math.max(0, ...petals.map((petal) => Math.max(petal.value, petal.previous)))
  const largestShare = Math.max(0, ...petals.map((petal) => petal.share))
  const describe = (petal: RosePetal) => `${petal.label}: ${formatValue(petal.value)}, ${formatShare(petal.share)}, ${previousLabel}: ${formatValue(petal.previous)}`

  const renderPetal = (shape: PieSectorShapeProps) => {
    const petal = petals[shape.index]
    if (!petal) {
      return <g />
    }

    const state = highlight.stateOf(petal.key)
    const inner = Number(shape.innerRadius)
    const outer = Number(shape.outerRadius)
    const base = petal.isOthers ? OTHERS_SERIES_COLOR : color
    const intensity = petal.isOthers || largestShare === 0 ? MIN_INTENSITY_PERCENT : MIN_INTENSITY_PERCENT + ((100 - MIN_INTENSITY_PERCENT) * petal.share) / largestShare
    const middle = ((shape.midAngle ?? 0) * Math.PI) / 180
    const shift = state === "active" ? `translate(${(DETACH_DISTANCE * Math.cos(middle)).toFixed(2)}px, ${(-DETACH_DISTANCE * Math.sin(middle)).toFixed(2)}px)` : undefined
    const sector = { cx: shape.cx, cy: shape.cy, innerRadius: inner, startAngle: shape.startAngle, endAngle: shape.endAngle }

    return (
      <g
        data-state={state}
        style={{ transform: shift, opacity: state === "dimmed" ? CHART_DIMMED_OPACITY : 1, transition: animate ? CHART_HIGHLIGHT_TRANSITION : undefined }}
      >
        <Sector
          {...sector}
          outerRadius={petalOuterRadius(petal.value, largest, inner, outer)}
          fill={`color-mix(in oklab, ${base} ${intensity}%, var(--card))`}
          stroke={base}
          strokeWidth={state === "active" ? 2 : 1}
        />
        {petal.previous > 0 ? (
          <Sector
            {...sector}
            data-previous
            outerRadius={petalOuterRadius(petal.previous, largest, inner, outer)}
            fill="none"
            stroke="var(--muted-foreground)"
            strokeWidth={1}
            strokeDasharray={PREVIOUS_DASH}
          />
        ) : null}
      </g>
    )
  }

  return (
    <figure className="m-0 flex flex-col gap-2">
      {/* The chart is decorative for assistive tech: the data is exposed as text below. */}
      <div aria-hidden className="relative mx-auto h-64 w-full max-w-sm">
        <ResponsiveContainer width="100%" height="100%">
          <PieChart accessibilityLayer={false}>
            <Pie
              data={petals.map((petal) => ({ key: petal.key, slice: 1 }))}
              dataKey="slice"
              nameKey="key"
              startAngle={START_ANGLE}
              endAngle={END_ANGLE}
              innerRadius={INNER_RADIUS}
              outerRadius={OUTER_RADIUS}
              paddingAngle={PETAL_GAP_DEGREES}
              stroke="none"
              isAnimationActive={animate}
              animationDuration={CHART_ENTRANCE_DURATION_MS}
              shape={renderPetal}
              onMouseEnter={(_, index) => highlight.setActiveKey(petals[index]?.key ?? null)}
              onMouseLeave={() => highlight.setActiveKey(null)}
            />
          </PieChart>
        </ResponsiveContainer>
        <div className="pointer-events-none absolute inset-0 flex flex-col items-center justify-center text-center">
          <span className="text-[10px] text-muted-foreground">{totalLabel}</span>
          <span className="text-xs font-semibold tabular-nums text-foreground">{formatValue(total)}</span>
        </div>
      </div>
      <figcaption className="sr-only">{title}</figcaption>
      <ChartReadout label={title} items={petals.map((petal) => ({ key: petal.key, text: describe(petal) }))} highlight={highlight} />
      <ul aria-label={`${title} (${currentLabel} / ${previousLabel})`} className="flex flex-wrap items-center justify-center gap-x-4 gap-y-1 text-xs text-muted-foreground">
        <li className="flex items-center gap-1.5">
          <span aria-hidden className="size-2.5 rounded-sm" style={{ backgroundColor: color }} />
          {currentLabel}
        </li>
        <li className="flex items-center gap-1.5">
          <span aria-hidden className="h-0 w-4 border-t border-dashed border-muted-foreground" />
          {previousLabel}
        </li>
      </ul>
    </figure>
  )
}
