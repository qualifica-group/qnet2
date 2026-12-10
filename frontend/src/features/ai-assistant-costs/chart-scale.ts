const TICK_INTERVALS = 4
/** Steps of a readable axis, as multiples of a power of ten. */
const NICE_STEPS = [1, 2, 2.5, 5, 10]
const NICE_INTEGER_STEPS = [1, 2, 5, 10]
/** Decimals kept when building a tick, so 0.1 * 3 does not show as 0.30000000000000004. */
const TICK_PRECISION = 10

export interface ValueScale {
  max: number
  ticks: number[]
}

/** Value axis from zero to a rounded-up maximum: at most `TICK_INTERVALS` readable steps; `integers` keeps the steps whole (counts). */
export function niceScale(maxValue: number, integers = false): ValueScale {
  const positive = Number.isFinite(maxValue) && maxValue > 0 ? maxValue : 1
  const raw = positive / TICK_INTERVALS
  const magnitude = 10 ** Math.floor(Math.log10(raw))
  const steps = integers ? NICE_INTEGER_STEPS : NICE_STEPS
  const normalized = steps.find((step) => step * magnitude >= raw) ?? 10
  const step = integers ? Math.max(1, normalized * magnitude) : normalized * magnitude
  const count = Math.ceil(positive / step - 1e-9)

  return { max: Number((count * step).toFixed(TICK_PRECISION)), ticks: Array.from({ length: count + 1 }, (_, i) => Number((i * step).toFixed(TICK_PRECISION))) }
}

/** Position of a value on the axis, 0..100. */
export function percentOf(value: number, scale: ValueScale): number {
  return Math.min(100, Math.max(0, (value / scale.max) * 100))
}
