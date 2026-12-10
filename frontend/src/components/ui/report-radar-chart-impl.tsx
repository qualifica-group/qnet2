import { PolarAngleAxis, PolarGrid, PolarRadiusAxis, Radar, RadarChart, ResponsiveContainer, Tooltip } from "recharts"

import type { ReportRadarChartProps } from "@/components/ui/report-radar-chart"
import { CHART_AXIS_TICK, CHART_TOOLTIP_CONTENT_STYLE } from "@/components/ui/stat-chart-tokens"

const SERIES_COLOR = "var(--chart-1)"
const FILL_OPACITY = 0.3
/** Room for the category labels around the polygon, in px: long names stay inside the card on a phone. */
const CHART_MARGIN = { top: 8, right: 32, bottom: 8, left: 32 } as const

function defaultFormatValue(value: number): string {
  return value.toLocaleString()
}

/** Recharts-backed radar. Loaded lazily by `ReportRadarChart`: do not import it eagerly. */
export default function ReportRadarChartImpl({
  title,
  points,
  formatValue = defaultFormatValue,
}: Pick<ReportRadarChartProps, "title" | "points" | "formatValue">) {
  return (
    <figure className="m-0 flex flex-col">
      {/* The chart is decorative for assistive tech: the data is exposed as text below. */}
      <div aria-hidden className="h-64 w-full overflow-hidden">
        <ResponsiveContainer width="100%" height="100%">
          <RadarChart accessibilityLayer={false} data={points} margin={CHART_MARGIN} outerRadius="70%">
            <PolarGrid stroke="var(--border)" />
            <PolarAngleAxis dataKey="label" tick={CHART_AXIS_TICK} />
            <PolarRadiusAxis tick={false} axisLine={false} tickFormatter={(value: number) => formatValue(value)} />
            <Tooltip
              contentStyle={CHART_TOOLTIP_CONTENT_STYLE}
              labelStyle={{ color: "var(--muted-foreground)" }}
              itemStyle={{ color: "var(--popover-foreground)" }}
              formatter={(value) => formatValue(Number(value))}
            />
            <Radar
              dataKey="value"
              name={title}
              stroke={SERIES_COLOR}
              fill={SERIES_COLOR}
              fillOpacity={FILL_OPACITY}
              isAnimationActive={false}
            />
          </RadarChart>
        </ResponsiveContainer>
      </div>
      <figcaption className="sr-only">{title}</figcaption>
      <ul className="sr-only">
        {points.map((point) => (
          <li key={point.label}>{`${point.label}: ${formatValue(point.value)}`}</li>
        ))}
      </ul>
    </figure>
  )
}
