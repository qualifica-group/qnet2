import * as React from 'react'
import { afterEach, describe, expect, it, vi } from 'vitest'
import { act, fireEvent, render, screen, within } from '@testing-library/react'

import { ReportBarChart } from '@/components/ui/report-bar-chart'
import { ReportStackedColumnChart } from '@/components/ui/report-stacked-column-chart'
import { TrendLineChart } from '@/components/ui/trend-line-chart'

// jsdom reports a 0x0 layout: only the sizing wrapper is replaced, the chart stays real.
vi.mock('recharts', async (importOriginal) => {
  const actual = await importOriginal<typeof import('recharts')>()

  return {
    ...actual,
    ResponsiveContainer: ({ children }: { children: React.ReactElement }) =>
      React.cloneElement(children as React.ReactElement<{ width: number; height: number }>, { width: 400, height: 300 }),
  }
})

const money = (value: number) => `$${value.toFixed(2)}`
const share = (value: number) => `${Math.round(value * 100)}%`
const DAYS = ['d1', 'd2', 'd3']
const HEADLINE = { label: 'Total', value: '$9.99' }

const barChart = (extra: Partial<React.ComponentProps<typeof ReportBarChart>> = {}) => (
  <ReportBarChart
    title="Cost per model"
    points={[
      { label: 'acme/pro', value: 1.5 },
      { label: 'acme/mini', value: 0.5 },
    ]}
    formatValue={money}
    {...extra}
  />
)

const columnsChart = (extra: Partial<React.ComponentProps<typeof ReportStackedColumnChart>> = {}) => (
  <ReportStackedColumnChart
    title="Requests per day"
    categories={DAYS}
    series={[
      { key: 'ok', label: 'Completed', values: [3, 0, 2], color: 'var(--chart-1)' },
      { key: 'ko', label: 'Failed', values: [1, 0, 0], color: 'var(--chart-2)' },
    ]}
    {...extra}
  />
)

const trendChart = (extra: Partial<React.ComponentProps<typeof TrendLineChart>> = {}) => (
  <TrendLineChart
    title="Cost per day"
    months={DAYS}
    series={[
      { key: 'cost', label: 'Cost', values: [0.5, 0, 0.0627], color: 'var(--series)' },
      { key: 'average', label: 'Average', values: [0.5, 0.25, 0.1876], dashed: true },
    ]}
    formatValue={money}
    {...extra}
  />
)

const readout = async (name: string) => within(await screen.findByRole('list', { name }, { timeout: 5000 })).getAllByRole('listitem')

describe.each([
  ['bars', barChart, 'Cost per model'],
  ['columns', columnsChart, 'Requests per day'],
  ['trend', trendChart, 'Cost per day'],
])('%s: shared visual language', (_name, build, title) => {
  afterEach(() => vi.unstubAllGlobals())

  it('shows the headline next to the title only when asked', async () => {
    const { rerender } = render(build())
    await readout(title)
    expect(screen.queryByText('$9.99')).not.toBeInTheDocument()

    rerender(build({ headline: HEADLINE }))
    expect(screen.getByText('$9.99')).toBeInTheDocument()
    expect(screen.getByText('Total')).toBeInTheDocument()
  })

  it('without the highlight there is no keyboard stop, no status line and no state', async () => {
    render(build())
    const list = await readout(title)

    list.forEach((item) => {
      expect(item).not.toHaveAttribute('tabindex')
      expect(item).not.toHaveAttribute('data-state')
    })
    expect(screen.queryByRole('status')).not.toBeInTheDocument()
  })

  it('with the highlight: one tab stop, focus highlights an element and reads it out, the others recede', async () => {
    render(build({ highlight: true }))
    const list = await readout(title)

    expect(list.filter((item) => item.getAttribute('tabindex') === '0')).toHaveLength(1)
    act(() => list[0].focus())
    expect(list[0]).toHaveAttribute('data-state', 'active')
    expect(list[1]).toHaveAttribute('data-state', 'dimmed')
    expect(screen.getByRole('status')).toHaveTextContent(list[0].textContent ?? 'missing')

    fireEvent.keyDown(list[0], { key: 'ArrowRight' })
    expect(list[1]).toHaveFocus()
    fireEvent.keyDown(list[1], { key: 'End' })
    expect(list[list.length - 1]).toHaveFocus()

    act(() => list[list.length - 1].blur())
    expect(screen.getByRole('status')).toBeEmptyDOMElement()
    expect(list[0]).toHaveAttribute('data-state', 'idle')
  })

  it('the chart stays decorative to assistive technology: no svg keyboard stop', async () => {
    const { container } = render(build({ highlight: true }))
    await readout(title)

    expect(container.querySelector('svg[tabindex="0"]')).toBeNull()
  })
})

describe('bars', () => {
  it('announces the share of the total when a share formatter is given', async () => {
    render(barChart({ formatShare: share, highlight: true }))

    expect((await readout('Cost per model')).map((item) => item.textContent)).toEqual(['acme/pro: $1.50, 75%', 'acme/mini: $0.50, 25%'])
  })

  it('keeps the plain "label: amount" text without a share formatter', async () => {
    render(barChart())

    expect((await readout('Cost per model')).map((item) => item.textContent)).toEqual(['acme/pro: $1.50', 'acme/mini: $0.50'])
  })

  it('paints the bars with the given color', async () => {
    const { container } = render(barChart({ color: 'var(--series)' }))
    await readout('Cost per model')

    expect(container.querySelector('.recharts-bar-rectangle path')?.getAttribute('fill')).toBe('var(--series)')
  })

  it('dims the other bars when one is highlighted', async () => {
    const { container } = render(barChart({ highlight: true }))
    const list = await readout('Cost per model')

    act(() => list[0].focus())
    const opacities = Array.from(container.querySelectorAll('.recharts-bar-rectangle path')).map((bar) => bar.getAttribute('fill-opacity'))
    expect(opacities).toEqual(['1', '0.35'])
  })
})

describe('columns', () => {
  it('announces each category with every series', async () => {
    render(columnsChart({ highlight: true }))

    expect((await readout('Requests per day'))[0].textContent).toBe('d1: Completed 3, Failed 1')
  })

  it('dims the segments of the other columns when one is highlighted', async () => {
    const { container } = render(columnsChart({ highlight: true }))
    const list = await readout('Requests per day')

    act(() => list[1].focus())
    const dimmed = Array.from(container.querySelectorAll('.recharts-bar-rectangle path')).filter((bar) => bar.getAttribute('fill-opacity') === '1')
    // only the active column (no value on d2: no segment is drawn for it) stays opaque
    expect(dimmed).toHaveLength(0)
  })
})

describe('trend', () => {
  it('draws the dashed series as a thin reference line without markers, in the given colors', async () => {
    const { container } = render(trendChart({ highlight: true }))
    await readout('Cost per day')

    const lines = Array.from(container.querySelectorAll('.recharts-line-curve'))
    expect(lines.map((line) => line.getAttribute('stroke'))).toEqual(['var(--series)', 'var(--chart-2)'])
    expect(lines[0].getAttribute('stroke-dasharray')).toBeNull()
    expect(lines[1].getAttribute('stroke-dasharray')).toBe('4 3')
    expect(container.querySelectorAll('.recharts-line-dots circle')).toHaveLength(3)
  })

  it('grows the marker of the active category and dims the others', async () => {
    const { container } = render(trendChart({ highlight: true }))
    const list = await readout('Cost per day')

    act(() => list[2].focus())
    const markers = Array.from(container.querySelectorAll('.recharts-line-dots circle'))
    expect(markers.map((marker) => marker.getAttribute('r'))).toEqual(['2', '2', '4'])
    expect(markers.map((marker) => marker.getAttribute('fill-opacity'))).toEqual(['0.35', '0.35', '1'])
    expect(Array.from(container.querySelectorAll('.recharts-line-curve')).map((line) => line.getAttribute('stroke-opacity'))).toEqual(['0.35', '0.35'])
  })
})

describe('animation', () => {
  afterEach(() => vi.unstubAllGlobals())

  it.each([
    ['bars', barChart, 'Cost per model'],
    ['columns', columnsChart, 'Requests per day'],
    ['trend', trendChart, 'Cost per day'],
  ])('%s: does not break with the reduced-movement preference', async (_name, build, title) => {
    vi.stubGlobal('matchMedia', (query: string) => ({ matches: query.includes('reduce'), media: query, addEventListener: vi.fn(), removeEventListener: vi.fn() }))
    render(build({ animated: true, highlight: true } as never))

    expect(await readout(title)).not.toHaveLength(0)
  })
})
