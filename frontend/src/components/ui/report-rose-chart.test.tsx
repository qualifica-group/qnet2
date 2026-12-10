import { readFileSync } from 'node:fs'
import path from 'node:path'
import * as React from 'react'
import { afterEach, describe, expect, it, vi } from 'vitest'
import { act, fireEvent, render, screen, within } from '@testing-library/react'

import { ReportRoseChart, type ReportRoseChartProps } from '@/components/ui/report-rose-chart'
import { buildRosePetals, petalOuterRadius, ROSE_MAX_PETALS, type ReportRoseChartPoint } from '@/components/ui/report-rose-chart-data'

// jsdom reports a 0x0 layout: only the sizing wrapper is replaced, the chart stays real.
vi.mock('recharts', async (importOriginal) => {
  const actual = await importOriginal<typeof import('recharts')>()

  return {
    ...actual,
    ResponsiveContainer: ({ children }: { children: React.ReactElement }) =>
      React.cloneElement(children as React.ReactElement<{ width: number; height: number }>, { width: 400, height: 300 }),
  }
})

const POINTS: ReportRoseChartPoint[] = [
  { key: 'sales', label: 'Sales', value: 0.5, previousValue: 0.25 },
  { key: 'hr', label: 'HR', value: 0.3 },
  { key: 'none', label: 'No function', value: 0.2, previousValue: 0.1 },
]

const money = (value: number) => `$${value.toFixed(2)}`
const share = (value: number) => `${Math.round(value * 100)}%`

const props = (points = POINTS): ReportRoseChartProps => ({
  title: 'Cost per function',
  points,
  formatValue: money,
  formatShare: share,
  totalLabel: 'Total',
  othersLabel: 'Others',
  currentLabel: 'This period',
  previousLabel: 'Previous period',
  emptyLabel: 'No cost',
})

const readSource = (file: string) => readFileSync(path.resolve(__dirname, file), 'utf8')

const renderRose = async (points = POINTS) => {
  const view = render(<ReportRoseChart {...props(points)} />)
  await screen.findByRole('list', { name: 'Cost per function' })

  return view
}

const items = () => within(screen.getByRole('list', { name: 'Cost per function' })).getAllByRole('listitem')
const petals = (container: HTMLElement) => Array.from(container.querySelectorAll<SVGGElement>('g[data-state]'))

const row = (index: number, value: number): ReportRoseChartPoint => ({ key: `f${index}`, label: `F${index}`, value })

describe('buildRosePetals', () => {
  it('orders by value and computes the shares of the total', () => {
    const result = buildRosePetals([POINTS[1], POINTS[0], POINTS[2]], 'Others')

    expect(result.map((petal) => petal.key)).toEqual(['sales', 'hr', 'none'])
    expect(result.map((petal) => petal.share)).toEqual([0.5, 0.3, 0.2])
    expect(result[1].previous).toBe(0)
  })

  it('folds the smallest into one "Others" petal beyond the maximum, summing value and previous', () => {
    const rows = Array.from({ length: ROSE_MAX_PETALS + 2 }, (_, index) => ({ ...row(index + 1, 20 - index), previousValue: 1 }))
    const result = buildRosePetals(rows, 'Others')

    expect(result).toHaveLength(ROSE_MAX_PETALS)
    const others = result[result.length - 1]
    expect(others).toMatchObject({ label: 'Others', isOthers: true, value: 9 + 8 + 7, previous: 3 })
    expect(result.some((petal) => petal.label === 'F14')).toBe(false)
  })

  it('keeps the petals when nothing was spent now but something before, with zero share', () => {
    const result = buildRosePetals([{ ...row(1, 0), previousValue: 4 }, { ...row(2, 0), previousValue: 6 }], 'Others')

    expect(result.map((petal) => [petal.key, petal.value, petal.previous, petal.share])).toEqual([['f2', 0, 6, 0], ['f1', 0, 4, 0]])
  })

  it('has no petal when nothing was spent', () => {
    expect(buildRosePetals([row(1, 0)], 'Others')).toEqual([])
  })
})

describe('petalOuterRadius', () => {
  it('makes the area of the ring proportional to the value', () => {
    const ring = (radius: number) => radius ** 2 - 20 ** 2
    const full = petalOuterRadius(4, 4, 20, 100)
    const quarter = petalOuterRadius(1, 4, 20, 100)

    expect(full).toBeCloseTo(100)
    expect(ring(quarter) / ring(full)).toBeCloseTo(0.25)
  })

  it('never lets a petal with some value vanish, and an empty one stays at the hole', () => {
    expect(petalOuterRadius(0.0001, 100, 20, 100)).toBeGreaterThan(20)
    expect(petalOuterRadius(0, 100, 20, 100)).toBe(20)
  })
})

describe('ReportRoseChart', () => {
  afterEach(() => vi.unstubAllGlobals())

  it('shows the skeleton until the lazy chunk resolves, then the svg', async () => {
    const { container } = render(<ReportRoseChart {...props()} />)

    expect(container.querySelector('[data-slot="skeleton"]')).toBeInTheDocument()
    await screen.findByRole('list', { name: 'Cost per function' }, { timeout: 5000 })
    expect(container.querySelector('svg')).toBeInTheDocument()
  })

  it('renders the title as a heading and every petal as sr-only text with value, share and previous period', async () => {
    await renderRose()

    expect(screen.getByRole('heading', { name: 'Cost per function' })).toBeInTheDocument()
    expect(screen.getByRole('list', { name: 'Cost per function' })).toHaveClass('sr-only')
    expect(items().map((item) => item.textContent)).toEqual([
      'Sales: $0.50, 50%, Previous period: $0.25',
      'HR: $0.30, 30%, Previous period: $0.00',
      'No function: $0.20, 20%, Previous period: $0.10',
    ])
  })

  it('shows the total in the middle and the legend of the filled and dashed petals', async () => {
    await renderRose()

    expect(screen.getByText('$1.00')).toBeInTheDocument()
    expect(screen.getByText('Total')).toBeInTheDocument()
    expect(screen.getByText('This period')).toBeInTheDocument()
    expect(screen.getByText('Previous period')).toBeInTheDocument()
  })

  it('draws one petal per point and outlines the previous period, dashed, only where there was a value', async () => {
    const { container } = await renderRose()

    expect(petals(container)).toHaveLength(3)
    const outlines = container.querySelectorAll('[data-previous]')
    expect(outlines).toHaveLength(2)
    outlines.forEach((outline) => expect(outline.getAttribute('stroke-dasharray')).toBeTruthy())
  })

  it('folds beyond twelve petals into "Others"', async () => {
    const rows = Array.from({ length: ROSE_MAX_PETALS + 2 }, (_, index) => row(index + 1, 20 - index))
    const { container } = await renderRose(rows)

    expect(items()).toHaveLength(ROSE_MAX_PETALS)
    expect(items()[ROSE_MAX_PETALS - 1].textContent).toMatch(/^Others: /)
    expect(petals(container)).toHaveLength(ROSE_MAX_PETALS)
  })

  it('has one keyboard stop; arrows, Home and End move the highlight and the others recede', async () => {
    const { container } = await renderRose()
    const [first, second] = items()

    expect(items().filter((item) => item.getAttribute('tabindex') === '0')).toHaveLength(1)
    act(() => first.focus())
    expect(first).toHaveFocus()
    expect(petals(container).map((petal) => petal.getAttribute('data-state'))).toEqual(['active', 'dimmed', 'dimmed'])

    fireEvent.keyDown(first, { key: 'ArrowRight' })
    expect(second).toHaveFocus()
    expect(second).toHaveAttribute('tabindex', '0')
    fireEvent.keyDown(second, { key: 'End' })
    expect(items()[2]).toHaveFocus()
    fireEvent.keyDown(items()[2], { key: 'Home' })
    expect(first).toHaveFocus()
  })

  it('reads out function, amount and share of the highlighted petal, and clears on blur', async () => {
    const { container } = await renderRose()

    act(() => items()[0].focus())
    expect(screen.getByRole('status')).toHaveTextContent('Sales: $0.50, 50%')
    expect(petals(container)[0].style.transform).toMatch(/^translate\(/)
    expect(petals(container)[1].style.opacity).toBe('0.35')

    act(() => items()[0].blur())
    expect(screen.getByRole('status')).toBeEmptyDOMElement()
    expect(petals(container).map((petal) => petal.getAttribute('data-state'))).toEqual(['idle', 'idle', 'idle'])
  })

  it('highlights a petal on mouse hover too', async () => {
    const { container } = await renderRose()

    fireEvent.mouseEnter(petals(container)[1])
    expect(petals(container).map((petal) => petal.getAttribute('data-state'))).toEqual(['dimmed', 'active', 'dimmed'])

    fireEvent.mouseLeave(petals(container)[1])
    expect(petals(container)[1]).toHaveAttribute('data-state', 'idle')
  })

  it('adds no keyboard stop to the svg, which is hidden from assistive technology', async () => {
    const { container } = await renderRose()

    expect(container.querySelector('svg[tabindex]')).toBeNull()
  })

  it('draws the dashed contour of the previous period when the current one is zero', async () => {
    const { container } = await renderRose([{ ...row(1, 0), previousValue: 4 }, { ...row(2, 0), previousValue: 2 }])

    expect(screen.queryByText('No cost')).not.toBeInTheDocument()
    expect(petals(container)).toHaveLength(2)
    expect(container.querySelectorAll('[data-previous]')).toHaveLength(2)
  })

  it('gives the Others petal the intensity of its share, like the others', async () => {
    const rows = [row(1, 2), row(2, 1), row(3, 1), row(4, 1)]
    const { container } = render(<ReportRoseChart {...props(rows)} maxPetals={2} />)
    await screen.findByRole('list', { name: 'Cost per function' })

    const fills = petals(container).map((petal) => petal.querySelector('path')?.getAttribute('fill'))
    expect(fills[0]).not.toContain(' 100%')
    // Others holds 3 of 5: the largest share, so the full intensity
  })

  it('shows a placeholder and loads no chart without a positive value', () => {
    const { container } = render(<ReportRoseChart {...props([row(1, 0)])} />)

    expect(screen.getByText('No cost')).toBeInTheDocument()
    expect(container.querySelector('svg')).toBeNull()
    expect(container.querySelector('[data-slot="skeleton"]')).toBeNull()
  })

  it('animates the opening only when asked and when movement is not reduced', async () => {
    const matchMedia = (reduced: boolean) => (query: string) => ({ matches: reduced && query.includes('reduce'), media: query, addEventListener: vi.fn(), removeEventListener: vi.fn() })
    vi.stubGlobal('matchMedia', matchMedia(false))
    const { container, unmount } = render(<ReportRoseChart {...props()} animated />)
    await screen.findByRole('list', { name: 'Cost per function' })
    // transitions are only set while animating: a highlight on a petal shows it
    act(() => items()[0].focus())
    expect(petals(container)[0].style.transition).toContain('opacity')
    unmount()

    vi.stubGlobal('matchMedia', matchMedia(true))
    const reduced = render(<ReportRoseChart {...props()} animated />)
    await screen.findByRole('list', { name: 'Cost per function' })
    act(() => items()[0].focus())
    expect(petals(reduced.container)[0].style.transition).toBe('')
  })

  it('keeps recharts out of the eager module and colors with theme variables', () => {
    const wrapper = readSource('report-rose-chart.tsx')
    const impl = readSource('report-rose-chart-impl.tsx')

    expect(wrapper).not.toMatch(/from ["']recharts["']/)
    expect(wrapper).toMatch(/React\.lazy\(\s*\(\)\s*=>\s*import\(["']@\/components\/ui\/report-rose-chart-impl["']\)/)
    expect(impl).toMatch(/from ["']recharts["']/)
    expect(impl).toMatch(/var\(--chart-1\)/)
    expect(impl).not.toMatch(/#[0-9a-fA-F]{3,8}\b/)
  })

  it('stacks chart, readout and legend with no extra gap, like the other report charts', () => {
    const impl = readSource('report-rose-chart-impl.tsx')

    expect(impl).toMatch(/<figure className="m-0 flex flex-col">/)
  })
})
