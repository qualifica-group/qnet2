import { describe, expect, it } from 'vitest'

import { buildPetals, MAX_PETALS, petalOuterRadius, petalPath, type FunctionRoseRow } from './function-rose'

const LABELS = { noFunctionLabel: 'No function', othersLabel: 'Others' }

const row = (id: number | null, name: string | null, cost: string, previous = '0'): FunctionRoseRow => ({
  business_function_id: id,
  name,
  cost_usd: cost,
  previous_cost_usd: previous,
})

describe('buildPetals', () => {
  it('orders by cost, computes the share of the total and names the no-function row', () => {
    const petals = buildPetals([row(null, null, '0.05'), row(1, 'Sales', '0.25', '0.1'), row(2, 'HR', '0.2')], LABELS)

    expect(petals.map((petal) => petal.label)).toEqual(['Sales', 'HR', 'No function'])
    expect(petals.map((petal) => petal.share)).toEqual([0.5, 0.4, 0.1])
    expect(petals[0]).toMatchObject({ cost: 0.25, previous: 0.1, isOthers: false })
  })

  it('keeps up to the maximum as they are and groups the smallest into "Others" beyond it', () => {
    const rows = Array.from({ length: MAX_PETALS + 3 }, (_, i) => row(i + 1, `F${i + 1}`, String(100 - i), '1'))

    const petals = buildPetals(rows, LABELS)

    expect(petals).toHaveLength(MAX_PETALS)
    expect(petals.at(-1)).toMatchObject({ label: 'Others', isOthers: true })
    // F12..F15 fold in: costs 89+88+87+86, previous 4 x 1
    expect(petals.at(-1)).toMatchObject({ cost: 350, previous: 4 })
    expect(petals.reduce((sum, petal) => sum + petal.share, 0)).toBeCloseTo(1)
  })

  it('does not group at exactly the maximum', () => {
    const rows = Array.from({ length: MAX_PETALS }, (_, i) => row(i + 1, `F${i + 1}`, '1'))

    expect(buildPetals(rows, LABELS).some((petal) => petal.isOthers)).toBe(false)
  })

  it('has no petals and no NaN share when nothing was spent', () => {
    expect(buildPetals([], LABELS)).toEqual([])
    expect(buildPetals([row(1, 'Sales', '0')], LABELS)).toEqual([])
  })
})

describe('petalOuterRadius', () => {
  it('makes the area of the petal proportional to the cost', () => {
    const area = (radius: number) => radius ** 2 - 10 ** 2

    expect(petalOuterRadius(10, 10, 10, 50)).toBeCloseTo(50)
    expect(area(petalOuterRadius(5, 10, 10, 50))).toBeCloseTo(area(50) / 2)
    expect(petalOuterRadius(0, 10, 10, 50)).toBe(10)
  })

  it('never lets a cost vanish', () => {
    expect(petalOuterRadius(0.0001, 100, 10, 50) - 10).toBeGreaterThanOrEqual(2)
  })
})

describe('petalPath', () => {
  it('is a closed annular sector between the two radii', () => {
    const path = petalPath({ index: 0, count: 4, innerRadius: 10, outerRadius: 50 })

    expect(path.startsWith('M')).toBe(true)
    expect(path.endsWith('Z')).toBe(true)
    expect(path).not.toContain('NaN')
  })

  it('draws a petal alone as a full ring sector without NaN', () => {
    expect(petalPath({ index: 0, count: 1, innerRadius: 10, outerRadius: 50 })).not.toContain('NaN')
  })
})
