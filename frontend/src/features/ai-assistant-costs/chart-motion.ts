import { useEffect, useRef, useState, type CSSProperties, type KeyboardEvent } from 'react'

import { motionAllowed } from '@/hooks/use-count-up'

/** Visual language shared by every chart of the costs page: the rose, the trend, the stacked columns and the bars. */

export type HighlightState = 'idle' | 'active' | 'dimmed'

export const OPEN_DURATION_MS = 450
/** Delay between the entrance of one element and the next, until the whole sequence reaches `MAX_STAGGER_TOTAL_MS`. */
export const OPEN_STAGGER_MS = 60
const MAX_STAGGER_TOTAL_MS = 780
export const OPEN_EASING = 'cubic-bezier(0.2, 0.8, 0.2, 1)'
const HIGHLIGHT_DURATION_MS = 150
export const HIGHLIGHT_TRANSITION = `transform ${HIGHLIGHT_DURATION_MS}ms ease-out, opacity ${HIGHLIGHT_DURATION_MS}ms ease-out`
export const DIMMED_OPACITY = 0.35

/** The one series color of the costs page: the same slot in every chart, an accessible one in dark mode too. */
export const PRIMARY_SERIES_CLASS = '[--series:var(--chart-1)] dark:[--series:var(--chart-2)]'
export const PRIMARY_SERIES_COLOR = 'var(--series)'

/** Delay of the element at `index` of `count`: a long sequence speeds up instead of lasting for seconds. */
export function entranceDelay(index: number, count: number): number {
  return index * Math.min(OPEN_STAGGER_MS, MAX_STAGGER_TOTAL_MS / Math.max(count, 1))
}

/** `animate` is false with the reduced-movement preference: the chart is then drawn complete, with no transition. */
export function useChartEntrance(): { animate: boolean; opened: boolean } {
  const [animate] = useState(motionAllowed)
  const [opened, setOpened] = useState(!animate)

  useEffect(() => {
    if (opened) {
      return
    }

    const frame = requestAnimationFrame(() => setOpened(true))

    return () => cancelAnimationFrame(frame)
  }, [opened])

  return { animate, opened }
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
 * One element at a time is the active one, the others are dimmed; pointer and keyboard focus drive it the same way.
 * `keys` lists the elements in reading order: only one of them is a tab stop (roving tabindex), arrows, Home and End move the focus.
 */
export function useHighlight(keys: string[]) {
  const [activeKey, setActiveKey] = useState<string | null>(null)
  const [stopKey, setStopKey] = useState<string | null>(null)
  const elements = useRef(new Map<string, HTMLElement | SVGElement>())
  const tabStop = stopKey !== null && keys.includes(stopKey) ? stopKey : keys[0]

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
    stateOf: (key: string): HighlightState => (activeKey === null ? 'idle' : key === activeKey ? 'active' : 'dimmed'),
    bind: (key: string) => ({
      tabIndex: key === tabStop ? 0 : -1,
      ref: (element: HTMLElement | SVGElement | null) => {
        if (element) {
          elements.current.set(key, element)
        } else {
          elements.current.delete(key)
        }
      },
      onKeyDown: (event: KeyboardEvent) => move(key, event),
      onPointerEnter: () => setActiveKey(key),
      onPointerLeave: () => setActiveKey(null),
      onFocus: () => {
        setActiveKey(key)
        setStopKey(key)
      },
      onBlur: () => setActiveKey(null),
    }),
  }
}

/** Dimming of the elements that are not the active one. */
export function dimStyle(state: HighlightState, animate: boolean): CSSProperties {
  return { opacity: state === 'dimmed' ? DIMMED_OPACITY : 1, transition: animate ? HIGHLIGHT_TRANSITION : undefined }
}

/** Grows an element from `origin` (for example "bottom" or "left") to full size, one after the other. */
export function growStyle(axis: 'x' | 'y' | 'xy', origin: string, entrance: { animate: boolean; opened: boolean }, index: number, count: number): CSSProperties {
  if (!entrance.animate) {
    return {}
  }

  const scale = entrance.opened ? 1 : 0

  return {
    transform: axis === 'x' ? `scaleX(${scale})` : axis === 'y' ? `scaleY(${scale})` : `scale(${scale})`,
    transformOrigin: origin,
    transition: `transform ${OPEN_DURATION_MS}ms ${OPEN_EASING} ${entranceDelay(index, count)}ms`,
  }
}
