import { Bar, BarChart, CartesianGrid, Legend, Rectangle, ResponsiveContainer, Tooltip, XAxis, YAxis, type BarShapeProps } from "recharts"

import {
  CHART_DIMMED_OPACITY,
  CHART_ENTRANCE_DURATION_MS,
  ChartReadout,
  useChartAnimation,
  useChartHighlight,
} from "@/components/ui/chart-highlight"
import type { ReportStackedColumnChartProps } from "@/components/ui/report-stacked-column-chart"
import {
  CHART_AXIS_TICK,
  CHART_SERIES_COLORS,
  CHART_TOOLTIP_CONTENT_STYLE,
} from "@/components/ui/stat-chart-tokens"

const STACK_ID = "stack"
const COLUMN_BAR_SIZE = 20
const VALUE_AXIS_WIDTH = 36
const CHART_MARGIN = { top: 4, right: 12, bottom: 0, left: 0 } as const
const LEGEND_STYLE = { fontSize: "0.75rem" } as const

function defaultFormatValue(value: number): string {
  return value.toLocaleString()
}

/** Recharts-backed stacked columns. Loaded lazily by `ReportStackedColumnChart`: do not import it eagerly. */
export default function ReportStackedColumnChartImpl({
  title,
  categories,
  series,
  formatValue = defaultFormatValue,
  highlight: highlighted,
  animated,
}: Pick<ReportStackedColumnChartProps, "title" | "categories" | "series" | "formatValue"> & { highlight: boolean; animated: boolean }) {
  const animate = useChartAnimation(animated)
  const highlight = useChartHighlight(categories.map((_, index) => String(index)))
  const rows = categories.map((category, index) => ({
    category,
    // Nested: a series may use any key, `category` included, without overwriting the category
    values: Object.fromEntries(series.map((item) => [item.key, item.values[index] ?? 0])) as Record<string, number>,
  }))

  const describe = (row: (typeof rows)[number]) =>
    `${row.category}: ${series.map((item) => `${item.label} ${formatValue(row.values[item.key])}`).join(", ")}`
  // The surface-colored outline keeps a 2px gap between the stacked segments
  const dimmable = (shape: BarShapeProps) => (
    <Rectangle
      x={shape.x}
      y={shape.y}
      width={shape.width}
      height={shape.height}
      fill={shape.fill}
      radius={shape.radius}
      stroke="var(--card)"
      strokeWidth={1}
      fillOpacity={highlight.stateOf(String(shape.index)) === "dimmed" ? CHART_DIMMED_OPACITY : 1}
    />
  )

  return (
    <figure className="m-0 flex flex-col">
      {/* The chart is decorative for assistive tech: the data is exposed as text below. */}
      <div aria-hidden className="h-48 w-full overflow-hidden sm:h-64">
        <ResponsiveContainer width="100%" height="100%">
          <BarChart
            accessibilityLayer={false}
            data={rows}
            margin={CHART_MARGIN}
            onMouseMove={
              highlighted
                ? (state) => highlight.setActiveKey(state.activeTooltipIndex === undefined ? null : String(state.activeTooltipIndex))
                : undefined
            }
            onMouseLeave={highlighted ? () => highlight.setActiveKey(null) : undefined}
          >
            <CartesianGrid stroke="var(--border)" strokeDasharray="3 3" vertical={false} />
            <XAxis dataKey="category" tick={CHART_AXIS_TICK} tickLine={false} axisLine={false} minTickGap={16} />
            <YAxis
              width={VALUE_AXIS_WIDTH}
              tick={CHART_AXIS_TICK}
              tickLine={false}
              axisLine={false}
              allowDecimals={false}
              tickFormatter={(value: number) => formatValue(value)}
            />
            <Tooltip
              cursor={{ fill: "var(--muted)" }}
              contentStyle={CHART_TOOLTIP_CONTENT_STYLE}
              labelStyle={{ color: "var(--muted-foreground)" }}
              itemStyle={{ color: "var(--popover-foreground)" }}
              formatter={(value) => formatValue(Number(value))}
            />
            <Legend iconSize={10} wrapperStyle={LEGEND_STYLE} />
            {series.map((item, index) => (
              <Bar
                key={item.key}
                dataKey={(row: (typeof rows)[number]) => row.values[item.key]}
                name={item.label}
                stackId={STACK_ID}
                fill={item.color ?? CHART_SERIES_COLORS[index % CHART_SERIES_COLORS.length]}
                maxBarSize={COLUMN_BAR_SIZE}
                isAnimationActive={animate}
                animationDuration={CHART_ENTRANCE_DURATION_MS}
                shape={highlighted ? dimmable : undefined}
              />
            ))}
          </BarChart>
        </ResponsiveContainer>
      </div>
      <figcaption className="sr-only">{title}</figcaption>
      <ChartReadout
        label={title}
        items={rows.map((row, index) => ({ key: String(index), text: describe(row) }))}
        highlight={highlighted ? highlight : undefined}
      />
    </figure>
  )
}
