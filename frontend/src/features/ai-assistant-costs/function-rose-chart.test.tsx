import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import { act, fireEvent, render, screen } from '@testing-library/react'

import { FunctionRoseChart, type FunctionRoseLabels } from './function-rose-chart'
import { MAX_PETALS, type FunctionRoseRow } from './function-rose'

const LABELS: FunctionRoseLabels = {
  total: 'Total',
  others: 'Others',
  noFunction: 'No function',
  current: 'This period',
  previous: 'Previous period',
  empty: 'No cost',
}

const formatAmount = (value: number) => `$${value.toFixed(2)}`
const formatShare = (value: number) => `${Math.round(value * 100)}%`

const row = (id: number | null, name: string | null, cost: string, previous = '0'): FunctionRoseRow => ({
  business_function_id: id,
  name,
  cost_usd: cost,
  previous_cost_usd: previous,
})

const ROWS = [row(1, 'Sales', '0.50', '0.25'), row(2, 'HR', '0.30'), row(null, null, '0.20', '0.10')]

function setReducedMotion(reduced: boolean) {
  vi.stubGlobal('matchMedia', (query: string) => ({ matches: reduced && query.includes('reduce'), media: query, addEventListener: vi.fn(), removeEventListener: vi.fn() }))
}

const renderChart = (rows = ROWS) =>
  render(<FunctionRoseChart title="Cost per function" rows={rows} labels={LABELS} formatAmount={formatAmount} formatShare={formatShare} />)

const petals = () => screen.getAllByRole('img', { name: /: \$/ })

const press = (key: string) => fireEvent.keyDown(document.activeElement as Element, { key })

describe('FunctionRoseChart', () => {
  beforeEach(() => setReducedMotion(true))
  afterEach(() => vi.unstubAllGlobals())

  it('has one tab stop; arrows move the highlight, Home and End go to the ends', () => {
    renderChart()
    const all = petals()

    expect(all.filter((petal) => petal.getAttribute('tabindex') === '0')).toHaveLength(1)

    act(() => all[0].focus())
    expect(all[0]).toHaveFocus()
    press('ArrowRight')
    expect(all[1]).toHaveFocus()
    expect(all[1]).toHaveAttribute('data-state', 'active')
    press('End')
    expect(all[all.length - 1]).toHaveFocus()
    press('Home')
    expect(all[0]).toHaveFocus()
  })

  it('draws one petal per function, the no-function one named, each announced with function, amount and share', () => {
    renderChart()

    expect(petals().map((petal) => petal.getAttribute('aria-label'))).toEqual([
      'Sales: $0.50, 50%, Previous period: $0.25',
      'HR: $0.30, 30%, Previous period: $0.00',
      'No function: $0.20, 20%, Previous period: $0.10',
    ])
    expect(screen.getByRole('group', { name: 'Cost per function' })).toBeInTheDocument()
  })

  it('shows the total in the middle', () => {
    renderChart()

    expect(screen.getByText('$1.00')).toBeInTheDocument()
    expect(screen.getByText('Total')).toBeInTheDocument()
  })

  it('outlines the previous period with a dashed contour only where there was cost', () => {
    const { container } = renderChart()

    const outlines = container.querySelectorAll('[data-previous]')
    expect(outlines).toHaveLength(2)
    outlines.forEach((outline) => expect(outline.getAttribute('stroke-dasharray')).toBeTruthy())
  })

  it('folds the smallest into one "Others" petal beyond the maximum', () => {
    const rows = Array.from({ length: MAX_PETALS + 2 }, (_, i) => row(i + 1, `F${i + 1}`, String(20 - i)))

    renderChart(rows)

    expect(petals()).toHaveLength(MAX_PETALS)
    expect(screen.getByRole('img', { name: /^Others: / })).toBeInTheDocument()
    expect(screen.queryByRole('img', { name: /^F14: / })).not.toBeInTheDocument()
  })

  it('shows the empty label when nothing was spent', () => {
    renderChart([row(1, 'Sales', '0')])

    expect(screen.getByText('No cost')).toBeInTheDocument()
    expect(screen.queryByRole('group')).not.toBeInTheDocument()
  })

  it('detaches the focused petal, dims the others and reads out function, amount and share', () => {
    renderChart()
    const [sales, hr] = petals()

    expect(sales).toHaveAttribute('tabindex', '0')
    fireEvent.focus(sales)

    expect(sales).toHaveAttribute('data-state', 'active')
    expect(hr).toHaveAttribute('data-state', 'dimmed')
    expect(screen.getByRole('status')).toHaveTextContent('Sales $0.50 50%')

    fireEvent.blur(sales)

    expect(sales).toHaveAttribute('data-state', 'idle')
    expect(screen.getByRole('status')).toBeEmptyDOMElement()
  })

  it('does the same on mouse hover', () => {
    renderChart()
    const [, hr, others] = petals()

    fireEvent.pointerEnter(hr)
    expect(hr).toHaveAttribute('data-state', 'active')
    expect(others).toHaveAttribute('data-state', 'dimmed')

    fireEvent.pointerLeave(hr)
    expect(hr).toHaveAttribute('data-state', 'idle')
  })

  it('opens the petals one after the other from the center unless movement is reduced', () => {
    setReducedMotion(false)
    renderChart()

    const delays = petals().map((petal) => petal.style.transition)
    expect(delays[0]).toContain('0ms')
    expect(new Set(delays).size).toBe(3)
  })

  it('has no animation with the reduced-movement preference', () => {
    renderChart()

    petals().forEach((petal) => {
      expect(petal.style.transition).toBe('')
      expect(petal.style.transform).toBe('scale(1)')
    })
  })
})
