import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import { act, fireEvent, render, screen } from '@testing-library/react'

import { formatCount, formatUsd } from './format'
import { CostBarsChart } from './cost-bars-chart'
import { CostColumnsChart } from './cost-columns-chart'
import { CostTrendChart } from './cost-trend-chart'

const NBSP = ' '
const formatShare = (value: number) => `${Math.round(value * 100)}%`
const DAYS = ['2026-11-01', '2026-11-02', '2026-11-03']

function setReducedMotion(reduced: boolean) {
  vi.stubGlobal('matchMedia', (query: string) => ({ matches: reduced && query.includes('reduce'), media: query, addEventListener: vi.fn(), removeEventListener: vi.fn() }))
}

const renderTrend = () =>
  render(
    <CostTrendChart
      title="Cost per day"
      categories={DAYS}
      series={[
        { key: 'cost', label: 'Cost', values: [0.5, 0, 0.0627] },
        { key: 'average', label: 'Average', values: [0.5, 0.25, 0.1876] },
      ]}
      totalLabel="Total"
      emptyLabel="No cost"
      formatValue={formatUsd}
    />,
  )

const renderColumns = () =>
  render(
    <CostColumnsChart
      title="Requests per day"
      categories={DAYS}
      series={[
        { key: 'ok', label: 'Completed', values: [3, 0, 2], color: 'var(--chart-1)' },
        { key: 'ko', label: 'Failed', values: [1, 0, 0], color: 'var(--chart-2)' },
      ]}
      totalLabel="Total"
      emptyLabel="No request"
      formatValue={formatCount}
    />,
  )

const renderBars = () =>
  render(
    <CostBarsChart
      title="Cost per model"
      points={[
        { label: 'acme/text-pro', value: 1.5 },
        { label: 'acme/mini', value: 0.5 },
      ]}
      totalLabel="Total"
      emptyLabel="No cost"
      formatValue={formatUsd}
      formatShare={formatShare}
    />,
  )

const items = () => screen.getAllByRole('img')

const press = (key: string) => fireEvent.keyDown(document.activeElement as Element, { key })

describe('cost charts share one visual language', () => {
  beforeEach(() => setReducedMotion(true))
  afterEach(() => vi.unstubAllGlobals())

  it.each([
    ['trend', renderTrend],
    ['columns', renderColumns],
    ['bars', renderBars],
  ])('%s: one tab stop, arrows move the highlight, Home and End go to the ends', (_name, renderChart) => {
    renderChart()
    const [first, second] = items()
    const last = items()[items().length - 1]

    expect(items().filter((item) => item.getAttribute('tabindex') === '0')).toHaveLength(1)

    act(() => first.focus())
    expect(first).toHaveFocus()

    press('ArrowRight')
    expect(second).toHaveFocus()
    expect(second).toHaveAttribute('data-state', 'active')
    expect(second).toHaveAttribute('tabindex', '0')
    expect(first).toHaveAttribute('tabindex', '-1')

    press('End')
    expect(last).toHaveFocus()
    press('ArrowDown')
    expect(last).toHaveFocus()

    press('Home')
    expect(first).toHaveFocus()
  })

  it('trend: announces each day with the amounts in the shared dollar format and shows the total', () => {
    renderTrend()

    expect(items().map((item) => item.getAttribute('aria-label'))).toEqual([
      `2026-11-01: Cost 0,50${NBSP}$, Average 0,50${NBSP}$`,
      `2026-11-02: Cost 0,00${NBSP}$, Average 0,25${NBSP}$`,
      `2026-11-03: Cost 0,0627${NBSP}$, Average 0,1876${NBSP}$`,
    ])
    expect(screen.getByText("0,5627 $")).toBeInTheDocument()
    expect(screen.getByText('Total')).toBeInTheDocument()
  })

  it('trend: the focused day is active and the others recede, its figures are read out', () => {
    renderTrend()
    const [first, second] = items()

    fireEvent.focus(first)

    expect(first).toHaveAttribute('data-state', 'active')
    expect(second).toHaveAttribute('data-state', 'dimmed')
    expect(screen.getByRole('status')).toHaveTextContent('2026-11-01: Cost 0,50 $, Average 0,50 $')

    fireEvent.blur(first)

    expect(second).toHaveAttribute('data-state', 'idle')
    expect(screen.getByRole('status')).toBeEmptyDOMElement()
  })

  it('columns: one focusable column per day, segments only where there are requests, total in evidence', () => {
    const { container } = renderColumns()

    expect(items()).toHaveLength(3)
    expect(items().map((item) => item.getAttribute('tabindex'))).toEqual(['0', '-1', '-1'])
    expect(container.querySelectorAll('[data-segment]')).toHaveLength(3)
    expect(screen.getByText('6')).toBeInTheDocument()
    expect(items()[0]).toHaveAttribute('aria-label', '2026-11-01: Completed 3, Failed 1')
  })

  it('columns: pointer hover highlights a column and dims the others', () => {
    renderColumns()
    const [first, , third] = items()

    fireEvent.pointerEnter(third)
    expect(third).toHaveAttribute('data-state', 'active')
    expect(first).toHaveAttribute('data-state', 'dimmed')
    expect(first.style.opacity).toBe('0.35')

    fireEvent.pointerLeave(third)
    expect(first).toHaveAttribute('data-state', 'idle')
  })

  it('bars: announces label, amount and share; focus reads it out and dims the other bars', () => {
    renderBars()
    const [pro, mini] = items()

    expect(pro).toHaveAttribute('aria-label', `acme/text-pro: 1,50${NBSP}$, 75%`)
    expect(screen.getByText("2,00 $")).toBeInTheDocument()

    fireEvent.focus(mini)

    expect(mini).toHaveAttribute('data-state', 'active')
    expect(pro).toHaveAttribute('data-state', 'dimmed')
    expect(screen.getByRole('status')).toHaveTextContent('acme/mini: 0,50 $, 25%')
  })

  it('bars: the longest bar fills the track, the others are proportional', () => {
    const { container } = renderBars()

    const widths = Array.from(container.querySelectorAll<HTMLElement>('.rounded-r-\\[4px\\]')).map((bar) => bar.style.width)
    expect(widths).toEqual(['100%', '33.33333333333333%'])
  })

  it('shows the empty label instead of a chart without data', () => {
    render(<CostBarsChart title="Cost per model" points={[]} totalLabel="Total" emptyLabel="No cost" formatValue={formatUsd} formatShare={formatShare} />)

    expect(screen.getByText('No cost')).toBeInTheDocument()
    expect(screen.queryAllByRole('img')).toHaveLength(0)
  })

  it('has no animation with the reduced-movement preference', () => {
    const { container } = renderColumns()

    items().forEach((item) => expect(item.style.transition).toBe(''))
    container.querySelectorAll<HTMLElement>('[data-segment]').forEach((segment) => expect(segment.parentElement?.style.transition).toBe(''))
  })

  it('animates the entrance one element after the other unless movement is reduced', () => {
    setReducedMotion(false)
    renderBars()

    const delays = items().map((item) => (item.querySelector('.rounded-r-\\[4px\\]') as HTMLElement).style.transition)
    expect(delays[0]).toContain('0ms')
    expect(new Set(delays).size).toBe(2)
    items().forEach((item) => expect(item.style.transition).toContain('opacity'))
  })

  it('trend: reveals the line from the left unless movement is reduced', () => {
    setReducedMotion(false)
    renderTrend()

    expect(screen.getByRole('group', { name: 'Cost per day' }).style.transition).toContain('clip-path')
  })
})
