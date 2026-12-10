import { useEffect, useState, type CSSProperties } from 'react'

import { motionAllowed } from '@/hooks/use-count-up'

/** Visual language shared by every chart of the costs page: the rose, the trend, the stacked columns and the bars. */

export type HighlightState = 'idle' | 'active' | 'dimmed'

export const OPEN_DURATION_MS = 450
/** Delay between the entrance of one element and the next, until the whole sequence reaches `MAX_STAGGER_TOTAL_MS`. */
export const OPEN_STAGGER_MS = 60
const MAX_STAGGER_TOTAL_MS = 780
export const OPEN_EASING = 'cubic-bezier(0.2, 0.8, 0.2, 1)'
export const HIGHLIGHT_TRANSITION = 'transform 150ms ease-out, opacity 150ms ease-out'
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

/** One element at a time is the active one, the others are dimmed; pointer and keyboard focus drive it the same way. */
export function useHighlight() {
  const [activeKey, setActiveKey] = useState<string | null>(null)

  return {
    activeKey,
    stateOf: (key: string): HighlightState => (activeKey === null ? 'idle' : key === activeKey ? 'active' : 'dimmed'),
    bind: (key: string) => ({
      onPointerEnter: () => setActiveKey(key),
      onPointerLeave: () => setActiveKey(null),
      onFocus: () => setActiveKey(key),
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
