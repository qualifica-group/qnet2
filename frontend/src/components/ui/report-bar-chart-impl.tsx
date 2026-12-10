import * as React from "react"
import {
  Bar,
  BarChart,
  CartesianGrid,
  Rectangle,
  ResponsiveContainer,
  Tooltip,
  XAxis,
  YAxis,
  type BarShapeProps,
} from "recharts"

import {
  CHART_DIMMED_OPACITY,
  CHART_ENTRANCE_DURATION_MS,
  ChartReadout,
  useChartAnimation,
  useChartHighlight,
} from "@/components/ui/chart-highlight"
import type { ReportBarChartPoint } from "@/components/ui/report-bar-chart"

/** Every theme color comes from a CSS variable so the chart follows dark mode (spec 0107 constraint). */
const SERIES_COLOR = "var(--chart-1)"
const AXIS_TICK = { fontSize: 10, fill: "var(--muted-foreground)" } as const
const TOOLTIP_CONTENT_STYLE: React.CSSProperties = {
  backgroundColor: "var(--popover)",
  border: "1px solid var(--border)",
  borderRadius: "var(--radius-md)",
  color: "var(--popover-foreground)",
  fontSize: "0.75rem",
  padding: "0.25rem 0.5rem",
}
const CHART_MARGIN = { top: 4, right: 8, bottom: 0, left: 4 } as const
/** Width recharts reserves for the category axis's labels, in px. */
const CATEGORY_AXIS_WIDTH = 96
/** With `fitLabels`: width of the category axis, in px. */
const FIT_CATEGORY_AXIS_WIDTH = 128
/** With `fitLabels`: the longest category label, ellipsis included, that fits the axis width at the tick font size. */
const CATEGORY_LABEL_MAX_CHARS = 22
/** With `fitLabels`: vertical room per category and the fixed part (value axis, margins), in px. */
const POINT_HEIGHT = 28
const CHART_CHROME_HEIGHT = 32

interface ReportBarChartImplProps {
  title: string
  points: ReportBarChartPoint[]
  formatValue?: (value: number) => string
  allowDecimals: boolean
  color?: string
  formatShare?: (value: number) => string
  fitLabels: boolean
  formatLabel?: (label: string) => string
  highlight: boolean
  animated: boolean
}

function defaultFormatValue(value: number): string {
  return value.toLocaleString()
}

function shortenLabel(label: string): string {
  return label.length > CATEGORY_LABEL_MAX_CHARS ? `${label.slice(0, CATEGORY_LABEL_MAX_CHARS - 1)}\u2026` : label
}

/**
 * Recharts-backed horizontal bar chart (`layout="vertical"`, spec 0107 D-7):
 * category/person names read left-to-right instead of rotated on an X axis.
 * Loaded lazily by `ReportBarChart` — do not import it eagerly.
 */
export default function ReportBarChartImpl({
  title,
  points,
  formatValue = defaultFormatValue,
  allowDecimals,
  color = SERIES_COLOR,
  formatShare,
  fitLabels,
  formatLabel,
  highlight: highlighted,
  animated,
}: ReportBarChartImplProps) {
  const animate = useChartAnimation(animated)
  const highlight = useChartHighlight(points.map((_, index) => String(index)))
  const total = points.reduce((sum, point) => sum + point.value, 0)
  const describe = (point: ReportBarChartPoint) =>
    formatShare
      ? `${point.label}: ${formatValue(point.value)}, ${formatShare(total > 0 ? point.value / total : 0)}`
      : `${point.label}: ${formatValue(point.value)}`
  const dimmable = (shape: BarShapeProps) => (
    <Rectangle
      x={shape.x}
      y={shape.y}
      width={shape.width}
      height={shape.height}
      fill={shape.fill}
      radius={shape.radius}
      fillOpacity={highlight.stateOf(String(shape.index)) === "dimmed" ? CHART_DIMMED_OPACITY : 1}
    />
  )

  return (
    <figure className="m-0 flex flex-col">
      {/* The chart itself is decorative for assistive tech: the data is exposed as text below. */}
      <div
        aria-hidden
        className="h-48 w-full sm:h-64"
        // Content-driven minimum, as in `comparison-bar-chart-impl`: h-48/sm:h-64 stay the floor for few points.
        style={fitLabels ? { minHeight: points.length * POINT_HEIGHT + CHART_CHROME_HEIGHT } : undefined}
      >
        <ResponsiveContainer width="100%" height="100%">
          <BarChart
            // The readout below is the keyboard layer once the highlight is on: one tab stop, not two
            accessibilityLayer={!highlighted}
            data={points}
            layout="vertical"
            margin={CHART_MARGIN}
            onMouseMove={
              highlighted
                ? (state) => highlight.setActiveKey(state.activeTooltipIndex === undefined ? null : String(state.activeTooltipIndex))
                : undefined
            }
            onMouseLeave={highlighted ? () => highlight.setActiveKey(null) : undefined}
          >
            <CartesianGrid stroke="var(--border)" strokeDasharray="3 3" horizontal={false} />
            <XAxis
              type="number"
              tick={AXIS_TICK}
              tickLine={false}
              axisLine={false}
              allowDecimals={allowDecimals}
              tickFormatter={(value: number) => formatValue(value)}
            />
            <YAxis
              type="category"
              dataKey="label"
              width={fitLabels ? FIT_CATEGORY_AXIS_WIDTH : CATEGORY_AXIS_WIDTH}
              // Every category keeps its label (recharts drops colliding ones by default); the full name stays in the tooltip.
              interval={fitLabels ? 0 : undefined}
              tickFormatter={fitLabels ? (label: string) => shortenLabel(formatLabel ? formatLabel(label) : label) : undefined}
              tick={AXIS_TICK}
              tickLine={false}
              axisLine={false}
            />
            <Tooltip
              cursor={{ fill: "var(--muted)" }}
              contentStyle={TOOLTIP_CONTENT_STYLE}
              labelStyle={{ color: "var(--muted-foreground)" }}
              itemStyle={{ color: "var(--popover-foreground)" }}
              formatter={(value) => formatValue(Number(value))}
            />
            <Bar
              dataKey="value"
              fill={color}
              radius={[0, 4, 4, 0]}
              isAnimationActive={animate}
              animationDuration={CHART_ENTRANCE_DURATION_MS}
              shape={highlighted ? dimmable : undefined}
            />
          </BarChart>
        </ResponsiveContainer>
      </div>
      <figcaption className="sr-only">{title}</figcaption>
      <ChartReadout
        label={title}
        items={points.map((point, index) => ({ key: String(index), text: describe(point) }))}
        highlight={highlighted ? highlight : undefined}
      />
    </figure>
  )
}
