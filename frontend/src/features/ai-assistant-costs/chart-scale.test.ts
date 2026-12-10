import { describe, expect, it } from 'vitest'

import { niceScale, percentOf } from './chart-scale'

describe('niceScale', () => {
  it('rounds the maximum up to a readable step and lists the ticks from zero', () => {
    expect(niceScale(1.5)).toEqual({ max: 1.5, ticks: [0, 0.5, 1, 1.5] })
    expect(niceScale(0.0627).ticks.at(-1)).toBeGreaterThanOrEqual(0.0627)
    expect(niceScale(87).ticks).toEqual([0, 25, 50, 75, 100])
  })

  it('keeps whole steps for counts, never below 1', () => {
    expect(niceScale(3, true)).toEqual({ max: 3, ticks: [0, 1, 2, 3] })
    expect(niceScale(10, true).ticks).toEqual([0, 5, 10])
    expect(niceScale(0, true)).toEqual({ max: 1, ticks: [0, 1] })
  })

  it('draws an axis even without data', () => {
    expect(niceScale(0).max).toBeGreaterThan(0)
    expect(niceScale(Number.NaN).max).toBeGreaterThan(0)
  })

  it('places a value as a percent of the axis, kept inside the plot', () => {
    expect(percentOf(1, { max: 4, ticks: [] })).toBe(25)
    expect(percentOf(9, { max: 4, ticks: [] })).toBe(100)
    expect(percentOf(-1, { max: 4, ticks: [] })).toBe(0)
  })
})
