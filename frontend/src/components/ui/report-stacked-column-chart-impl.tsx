import { Bar, BarChart, CartesianGrid, Legend, ResponsiveContainer, Tooltip, XAxis, YAxis } from "recharts"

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
}: Pick<ReportStackedColumnChartProps, "title" | "categories" | "series" | "formatValue">) {
  const rows = categories.map((category, index) => ({
    category,
    // Nested: a series may use any key, `category` included, without overwriting the category
    values: Object.fromEntries(series.map((item) => [item.key, item.values[index] ?? 0])) as Record<string, number>,
  }))

  return (
    <figure className="m-0 flex flex-col">
      {/* The chart is decorative for assistive tech: the data is exposed as text below. */}
      <div aria-hidden className="h-48 w-full overflow-hidden sm:h-64">
        <ResponsiveContainer width="100%" height="100%">
          <BarChart accessibilityLayer={false} data={rows} margin={CHART_MARGIN}>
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
                isAnimationActive={false}
              />
            ))}
          </BarChart>
        </ResponsiveContainer>
      </div>
      <figcaption className="sr-only">{title}</figcaption>
      <ul className="sr-only">
        {rows.map((row) => (
          <li key={row.category}>
            {`${row.category}: ${series.map((item) => `${item.label} ${formatValue(row.values[item.key])}`).join(", ")}`}
          </li>
        ))}
      </ul>
    </figure>
  )
}
