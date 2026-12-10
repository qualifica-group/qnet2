import { useEffect, useState, type CSSProperties } from 'react'

import { Card, CardContent } from '@/components/ui/card'
import { buildPetals, petalMiddleAngle, petalPath, type FunctionRoseRow, type RosePetal } from './function-rose'

export interface FunctionRoseLabels {
  total: string
  others: string
  noFunction: string
  /** Legend: the filled petals. */
  current: string
  /** Legend and announcement: the dashed contour. */
  previous: string
  empty: string
}

interface FunctionRoseChartProps {
  title: string
  rows: FunctionRoseRow[]
  labels: FunctionRoseLabels
  /** Display formatter of a dollar amount (the shared one of the costs page). */
  formatAmount: (value: number) => string
  /** Display formatter of a 0..1 share; defaults to the interface locale's percent. */
  formatShare?: (value: number) => string
}

/** Drawing space is -100..100 on both axes; the hole holds the total. */
const VIEW_RADIUS = 100
const INNER_RADIUS = 34
const OUTER_RADIUS = 92
/** A petal of a function with some cost never vanishes: at least this long. */
const MIN_PETAL_LENGTH = 2
/** How far the highlighted petal moves out from the center. */
const DETACH_DISTANCE = 6
const OPEN_DURATION_MS = 450
/** Delay between the opening of one petal and the next. */
const OPEN_STAGGER_MS = 60
const HIGHLIGHT_TRANSITION = 'transform 150ms ease-out, opacity 150ms ease-out'
const DIMMED_OPACITY = 0.35
/** Fill intensity runs from this share of the series color (smallest share) to 100% (largest): the light end stays above 2:1 on the card. */
const MIN_INTENSITY_PERCENT = 60
const PREVIOUS_DASH = '3 2'
const REDUCED_MOTION_QUERY = '(prefers-reduced-motion: reduce)'

const defaultFormatShare = (value: number) => value.toLocaleString(undefined, { style: 'percent', maximumFractionDigits: 1 })

/** False without `matchMedia` (tests, old engines) or when the user asked for reduced motion. */
function motionAllowed(): boolean {
  return typeof window !== 'undefined' && typeof window.matchMedia === 'function' && !window.matchMedia(REDUCED_MOTION_QUERY).matches
}

/** Nightingale rose of the cost per business function: petal length is the cost, color intensity the share; the dashed contour is the previous period. */
export function FunctionRoseChart({ title, rows, labels, formatAmount, formatShare = defaultFormatShare }: FunctionRoseChartProps) {
  const petals = buildPetals(rows, { noFunctionLabel: labels.noFunction, othersLabel: labels.others })
  const [animate] = useState(motionAllowed)
  const [opened, setOpened] = useState(!animate)
  const [activeKey, setActiveKey] = useState<string | null>(null)

  useEffect(() => {
    if (opened) {
      return
    }

    const frame = requestAnimationFrame(() => setOpened(true))

    return () => cancelAnimationFrame(frame)
  }, [opened])

  const total = petals.reduce((sum, petal) => sum + petal.cost, 0)
  const largest = Math.max(0, ...petals.map((petal) => Math.max(petal.cost, petal.previous)))
  const largestShare = Math.max(0, ...petals.map((petal) => petal.share))
  const active = petals.find((petal) => petal.key === activeKey)
  const lengthOf = (value: number) => (value > 0 ? Math.max(MIN_PETAL_LENGTH, ((OUTER_RADIUS - INNER_RADIUS) * value) / largest) : 0)
  const describe = (petal: RosePetal) => `${petal.label}: ${formatAmount(petal.cost)}, ${formatShare(petal.share)}, ${labels.previous}: ${formatAmount(petal.previous)}`

  return (
    <Card className="gap-2 py-3">
      <CardContent className="flex flex-col gap-2 px-3">
        <h3 className="truncate text-xs font-medium text-muted-foreground">{title}</h3>
        {petals.length === 0 ? (
          <p className="text-xs text-muted-foreground">{labels.empty}</p>
        ) : (
          <>
            <svg
              role="group"
              aria-label={title}
              viewBox={`${-VIEW_RADIUS} ${-VIEW_RADIUS} ${VIEW_RADIUS * 2} ${VIEW_RADIUS * 2}`}
              className="mx-auto h-64 w-full max-w-sm [--rose:var(--chart-1)] dark:[--rose:var(--chart-2)]"
            >
              {petals.map((petal, index) => {
                const state = activeKey === null ? 'idle' : petal.key === activeKey ? 'active' : 'dimmed'
                const angle = petalMiddleAngle(index, petals.length)
                const shift = state === 'active' ? `translate(${(DETACH_DISTANCE * Math.sin(angle)).toFixed(2)}px, ${(-DETACH_DISTANCE * Math.cos(angle)).toFixed(2)}px)` : 'translate(0, 0)'
                const base = petal.isOthers ? 'var(--muted-foreground)' : 'var(--rose)'
                const intensity = petal.isOthers || largestShare === 0 ? MIN_INTENSITY_PERCENT : MIN_INTENSITY_PERCENT + ((100 - MIN_INTENSITY_PERCENT) * petal.share) / largestShare
                const opening: CSSProperties = animate
                  ? { transform: opened ? 'scale(1)' : 'scale(0)', transformOrigin: '0 0', transition: `transform ${OPEN_DURATION_MS}ms cubic-bezier(0.2, 0.8, 0.2, 1) ${index * OPEN_STAGGER_MS}ms` }
                  : { transform: 'scale(1)' }
                const geometry = { index, count: petals.length, innerRadius: INNER_RADIUS }

                return (
                  <g
                    key={petal.key}
                    role="img"
                    aria-label={describe(petal)}
                    tabIndex={0}
                    data-state={state}
                    style={opening}
                    className="outline-none"
                    onPointerEnter={() => setActiveKey(petal.key)}
                    onPointerLeave={() => setActiveKey(null)}
                    onFocus={() => setActiveKey(petal.key)}
                    onBlur={() => setActiveKey(null)}
                  >
                    <g style={{ transform: shift, opacity: state === 'dimmed' ? DIMMED_OPACITY : 1, transition: animate ? HIGHLIGHT_TRANSITION : undefined }}>
                      <path
                        d={petalPath({ ...geometry, outerRadius: INNER_RADIUS + lengthOf(petal.cost) })}
                        fill={`color-mix(in oklab, ${base} ${intensity}%, var(--card))`}
                        stroke={base}
                        strokeWidth={state === 'active' ? 2 : 1}
                      />
                      {petal.previous > 0 ? (
                        <path
                          data-previous
                          d={petalPath({ ...geometry, outerRadius: INNER_RADIUS + lengthOf(petal.previous) })}
                          fill="none"
                          stroke="var(--muted-foreground)"
                          strokeWidth={1}
                          strokeDasharray={PREVIOUS_DASH}
                        />
                      ) : null}
                    </g>
                  </g>
                )
              })}
              <text textAnchor="middle" y={-3} fontSize={6} fill="var(--muted-foreground)">
                {labels.total}
              </text>
              <text textAnchor="middle" y={9} fontSize={11} fontWeight={600} fill="var(--foreground)">
                {formatAmount(total)}
              </text>
            </svg>
            <p role="status" className="min-h-4 text-center text-xs text-foreground">
              {active ? `${active.label} ${formatAmount(active.cost)} ${formatShare(active.share)}` : null}
            </p>
            <ul className="flex flex-wrap items-center justify-center gap-x-4 gap-y-1 text-xs text-muted-foreground">
              <li className="flex items-center gap-1.5">
                <span aria-hidden className="size-2.5 rounded-sm bg-chart-1 dark:bg-chart-2" />
                {labels.current}
              </li>
              <li className="flex items-center gap-1.5">
                <span aria-hidden className="h-0 w-4 border-t border-dashed border-muted-foreground" />
                {labels.previous}
              </li>
            </ul>
          </>
        )}
      </CardContent>
    </Card>
  )
}
