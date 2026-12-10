/** One row of the cost report by business function, with the cost of the previous period of the same length. */
export interface FunctionRoseRow {
  business_function_id: number | null
  name: string | null
  cost_usd: string
  previous_cost_usd: string
}

export interface RosePetal {
  key: string
  label: string
  cost: number
  previous: number
  /** Fraction of the total, 0..1. */
  share: number
  isOthers: boolean
}

export interface RoseLabels {
  noFunctionLabel: string
  othersLabel: string
}

/** Beyond this many functions the smallest fold into one "Others" petal (spec 0433, rose). */
export const MAX_PETALS = 12

/** Empty angle between two petals, in radians: the 2px surface gap of the marks spec at the usual radius. */
const PETAL_GAP_ANGLE = 0.03
const FULL_TURN = Math.PI * 2

/** Petals ordered by cost, the smallest folded into "Others" past `maxPetals`; money strings become numbers for display only. */
export function buildPetals(rows: FunctionRoseRow[], { noFunctionLabel, othersLabel }: RoseLabels, maxPetals = MAX_PETALS): RosePetal[] {
  const parsed = rows
    .map((row) => ({
      key: String(row.business_function_id ?? 'none'),
      label: row.name ?? noFunctionLabel,
      cost: Number(row.cost_usd),
      previous: Number(row.previous_cost_usd),
    }))
    .sort((a, b) => b.cost - a.cost)
  const total = parsed.reduce((sum, item) => sum + item.cost, 0)

  if (total <= 0) {
    return []
  }

  const withShare = (item: (typeof parsed)[number], isOthers: boolean): RosePetal => ({ ...item, share: item.cost / total, isOthers })

  if (parsed.length <= maxPetals) {
    return parsed.map((item) => withShare(item, false))
  }

  const kept = parsed.slice(0, maxPetals - 1)
  const folded = parsed.slice(maxPetals - 1)
  const others = {
    key: 'others',
    label: othersLabel,
    cost: folded.reduce((sum, item) => sum + item.cost, 0),
    previous: folded.reduce((sum, item) => sum + item.previous, 0),
  }

  return [...kept.map((item) => withShare(item, false)), withShare(others, true)]
}

/** A petal of a function with some cost never vanishes: at least this long. */
const MIN_PETAL_LENGTH = 2

/** Outer radius of a petal: the area between the hole and this radius is proportional to the cost (Nightingale), so the radius grows with its square root. */
export function petalOuterRadius(value: number, largest: number, innerRadius: number, outerRadius: number): number {
  if (value <= 0 || largest <= 0) {
    return innerRadius
  }

  const radius = Math.sqrt(innerRadius ** 2 + ((outerRadius ** 2 - innerRadius ** 2) * value) / largest)

  return Math.max(innerRadius + MIN_PETAL_LENGTH, radius)
}

/** Angle of the middle of petal `index`, from twelve o'clock, clockwise. */
export function petalMiddleAngle(index: number, count: number): number {
  return ((index + 0.5) / count) * FULL_TURN
}

const point = (angle: number, radius: number): string => `${(radius * Math.sin(angle)).toFixed(2)} ${(-radius * Math.cos(angle)).toFixed(2)}`

/** SVG path of the annular sector of a petal, centered on (0, 0). */
export function petalPath({ index, count, innerRadius, outerRadius }: { index: number; count: number; innerRadius: number; outerRadius: number }): string {
  const gap = count > 1 ? PETAL_GAP_ANGLE / 2 : 0
  // A single petal covers the whole turn: stop just short so the arc has two distinct ends.
  const end = count === 1 ? FULL_TURN - 0.001 : ((index + 1) / count) * FULL_TURN - gap
  const start = (index / count) * FULL_TURN + gap
  const largeArc = end - start > Math.PI ? 1 : 0

  return [
    `M ${point(start, innerRadius)}`,
    `L ${point(start, outerRadius)}`,
    `A ${outerRadius} ${outerRadius} 0 ${largeArc} 1 ${point(end, outerRadius)}`,
    `L ${point(end, innerRadius)}`,
    `A ${innerRadius} ${innerRadius} 0 ${largeArc} 0 ${point(start, innerRadius)}`,
    'Z',
  ].join(' ')
}
