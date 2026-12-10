export interface ReportRoseChartPoint {
  key: string
  label: string
  value: number
  /** Same measure over the previous period; drawn as a dashed contour on the petal. */
  previousValue?: number
}

export interface RosePetal {
  key: string
  label: string
  value: number
  previous: number
  /** Fraction of the total, 0..1. */
  share: number
  isOthers: boolean
}

/** Beyond this many points the smallest fold into one "Others" petal. */
export const ROSE_MAX_PETALS = 12
export const ROSE_OTHERS_KEY = "others"

/** Petals ordered by value, the smallest folded into "Others" past `maxPetals`. Nothing positive to draw (current or previous) gives no petal. */
export function buildRosePetals(points: ReportRoseChartPoint[], othersLabel: string, maxPetals = ROSE_MAX_PETALS): RosePetal[] {
  const sorted = points
    .map((point) => ({ key: point.key, label: point.label, value: point.value, previous: point.previousValue ?? 0 }))
    .sort((a, b) => b.value - a.value || b.previous - a.previous)
  const total = sorted.reduce((sum, item) => sum + item.value, 0)

  if (total <= 0 && sorted.every((item) => item.previous <= 0)) {
    return []
  }

  const withShare = (item: (typeof sorted)[number], isOthers: boolean): RosePetal => ({ ...item, share: total > 0 ? item.value / total : 0, isOthers })

  if (sorted.length <= maxPetals) {
    return sorted.map((item) => withShare(item, false))
  }

  const folded = sorted.slice(maxPetals - 1)
  const others = {
    key: ROSE_OTHERS_KEY,
    label: othersLabel,
    value: folded.reduce((sum, item) => sum + item.value, 0),
    previous: folded.reduce((sum, item) => sum + item.previous, 0),
  }

  return [...sorted.slice(0, maxPetals - 1).map((item) => withShare(item, false)), withShare(others, true)]
}

/** A petal with some value never vanishes: at least this long, in px. */
const MIN_PETAL_LENGTH = 2

/** Outer radius of a petal: the ring area between the hole and this radius is proportional to the value (Nightingale), so the radius grows with its square root. */
export function petalOuterRadius(value: number, largest: number, innerRadius: number, outerRadius: number): number {
  if (value <= 0 || largest <= 0) {
    return innerRadius
  }

  const radius = Math.sqrt(innerRadius ** 2 + ((outerRadius ** 2 - innerRadius ** 2) * value) / largest)

  return Math.max(innerRadius + MIN_PETAL_LENGTH, radius)
}
