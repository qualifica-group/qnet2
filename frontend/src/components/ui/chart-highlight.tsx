import { useEffect, useRef, useState, type KeyboardEvent } from "react"

import { motionAllowed } from "@/hooks/use-count-up"

/**
 * Visual language shared by the recharts-backed report charts (`ReportBarChart`, `ReportStackedColumnChart`,
 * `TrendLineChart`, `ReportRoseChart`): a headline figure, one highlighted element with the others dimmed
 * (pointer and keyboard drive it the same way), an announced read-out, an opt-in entrance animation that
 * respects the reduced-motion preference. Everything here is opt-in: a chart that does not ask looks as before.
 */

export type ChartHighlightState = "idle" | "active" | "dimmed"

export const CHART_DIMMED_OPACITY = 0.35
export const CHART_ENTRANCE_DURATION_MS = 700
export const CHART_HIGHLIGHT_TRANSITION = "transform 150ms ease-out, opacity 150ms ease-out"

export interface ChartHeadline {
  label: string
  value: string
}

/** `animated` is the caller's wish; the reduced-movement preference always wins. */
export function useChartAnimation(animated: boolean): boolean {
  const [allowed] = useState(() => animated && motionAllowed())

  return allowed
}

/** Keys that move the focus: previous, next, first and last element. */
const STEP_KEYS: Record<string, (index: number, last: number) => number> = {
  ArrowLeft: (index) => index - 1,
  ArrowUp: (index) => index - 1,
  ArrowRight: (index) => index + 1,
  ArrowDown: (index) => index + 1,
  Home: () => 0,
  End: (_index, last) => last,
}

/**
 * One element at a time is the active one, the others are dimmed. `keys` lists the elements in reading order:
 * only one of them is a tab stop (roving tabindex); arrows, Home and End move the focus.
 */
export function useChartHighlight(keys: string[]) {
  const [activeKey, setActiveKey] = useState<string | null>(null)
  const [stopKey, setStopKey] = useState<string | null>(null)
  const elements = useRef(new Map<string, HTMLElement>())
  const tabStop = stopKey !== null && keys.includes(stopKey) ? stopKey : keys[0]

  // The data changed under the pointer: an active element that no longer exists must not dim everything.
  useEffect(() => {
    if (activeKey !== null && !keys.includes(activeKey)) {
      setActiveKey(null)
    }
  }, [activeKey, keys])

  const move = (key: string, event: KeyboardEvent) => {
    const step = STEP_KEYS[event.key]
    if (!step) {
      return
    }

    event.preventDefault()
    const target = keys[Math.min(Math.max(step(keys.indexOf(key), keys.length - 1), 0), keys.length - 1)]
    elements.current.get(target)?.focus()
  }

  return {
    activeKey,
    setActiveKey,
    stateOf: (key: string): ChartHighlightState => (activeKey === null ? "idle" : key === activeKey ? "active" : "dimmed"),
    /** Props of the keyboard stop standing for one element. */
    itemProps: (key: string) => ({
      tabIndex: key === tabStop ? 0 : -1,
      ref: (element: HTMLElement | null) => {
        if (element) {
          elements.current.set(key, element)
        } else {
          elements.current.delete(key)
        }
      },
      onKeyDown: (event: KeyboardEvent) => move(key, event),
      onFocus: () => {
        setActiveKey(key)
        setStopKey(key)
      },
      onBlur: () => setActiveKey(null),
    }),
  }
}

export interface ChartReadoutItem {
  key: string
  text: string
}

/**
 * The data as text for assistive technology. With a highlight it is also the keyboard layer of the chart: every item
 * is a stop that highlights its element, and the active one is read out in a status line under the chart.
 */
export function ChartReadout({
  items,
  highlight,
  label,
}: {
  items: ChartReadoutItem[]
  highlight?: ReturnType<typeof useChartHighlight>
  label?: string
}) {
  const active = items.find((item) => item.key === highlight?.activeKey)

  return (
    <>
      <ul aria-label={label} className="sr-only">
        {items.map((item) => (
          <li key={item.key} data-state={highlight?.stateOf(item.key)} {...highlight?.itemProps(item.key)}>
            {item.text}
          </li>
        ))}
      </ul>
      {highlight ? (
        <p role="status" className="min-h-4 text-center text-xs text-foreground">
          {active?.text}
        </p>
      ) : null}
    </>
  )
}

/** Title of a chart card, with the key figure in evidence next to it when there is one. */
export function ChartHeading({
  title,
  headline,
  as: Heading = "h3",
}: {
  title: string
  headline?: ChartHeadline
  as?: "h2" | "h3" | "h4"
}) {
  const heading = <Heading className="truncate text-xs font-medium text-muted-foreground">{title}</Heading>

  if (!headline) {
    return heading
  }

  return (
    <div className="flex items-baseline justify-between gap-2">
      {heading}
      <p className="shrink-0 text-sm font-semibold tabular-nums text-foreground">
        <span className="mr-1 text-xs font-normal text-muted-foreground">{headline.label}</span>
        <span>{headline.value}</span>
      </p>
    </div>
  )
}
