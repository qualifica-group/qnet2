import { readFileSync } from 'node:fs'
import path from 'node:path'
import * as React from 'react'
import { describe, expect, it, vi } from 'vitest'
import { fireEvent, render, screen, within } from '@testing-library/react'

import { ReportBarChart, type ReportBarChartPoint } from '@/components/ui/report-bar-chart'

/**
 * Spec 0107 AC-046/AC-047, mirrors `stat-chart.test.tsx` (spec 0026 AC-013):
 * the recharts-backed bar chart must stay behind a lazy boundary, and every
 * bar must have a `sr-only` textual equivalent since the chart area itself
 * is `aria-hidden`.
 */

// jsdom reports a 0x0 layout, so recharts' ResponsiveContainer would render nothing.
// Only the sizing wrapper is replaced: the chart components under test stay real.
vi.mock('recharts', async (importOriginal) => {
  const actual = await importOriginal<typeof import('recharts')>()

  return {
    ...actual,
    ResponsiveContainer: ({ children }: { children: React.ReactElement }) =>
      React.cloneElement(children as React.ReactElement<{ width: number; height: number }>, {
        width: 400,
        height: 200,
      }),
  }
})

const POINTS: ReportBarChartPoint[] = [
  { label: 'GOL', value: 12 },
  { label: 'Consulenza', value: 0 },
  { label: 'APL', value: 7 },
]

const readSource = (file: string) => readFileSync(path.resolve(__dirname, file), 'utf8')

describe('ReportBarChart', () => {
  // Must run first: once any test has resolved the lazy import, React renders the
  // cached chunk synchronously and the Suspense fallback is never shown again.
  it('shows the skeleton fallback until the lazy chart chunk resolves', async () => {
    const { container } = render(<ReportBarChart title="Requests per category" points={POINTS} />)

    expect(container.querySelector('[data-slot="skeleton"]')).toBeInTheDocument()
    expect(container.querySelector('svg')).toBeNull()

    await screen.findByRole('list')

    expect(container.querySelector('svg')).toBeInTheDocument()
    expect(container.querySelector('[data-slot="skeleton"]')).toBeNull()
  })

  it('renders the title as a heading', () => {
    render(<ReportBarChart title="Requests per category" points={POINTS} />)

    expect(screen.getByRole('heading', { name: 'Requests per category' })).toBeInTheDocument()
  })

  it('hides the chart area from assistive tech and exposes every point as sr-only text (AC-047)', async () => {
    const { container } = render(<ReportBarChart title="Requests per category" points={POINTS} />)

    const list = await screen.findByRole('list')
    expect(list).toHaveClass('sr-only')

    const items = within(list).getAllByRole('listitem')
    expect(items.map((item) => item.textContent)).toEqual([
      'GOL: 12',
      'Consulenza: 0',
      'APL: 7',
    ])

    const chartArea = container.querySelector('svg')?.closest('[aria-hidden="true"]')
    expect(chartArea).toBeInTheDocument()
  })

  it('applies formatValue to the accessible values', async () => {
    render(
      <ReportBarChart
        title="Budget per operator"
        points={[{ label: 'Mario Rossi', value: 1500 }]}
        formatValue={(value) => `${value} EUR`}
      />,
    )

    const list = await screen.findByRole('list')

    expect(within(list).getByRole('listitem')).toHaveTextContent('Mario Rossi: 1500 EUR')
  })

  it('shows a discreet placeholder and loads no chart when there are no points', () => {
    const { container } = render(
      <ReportBarChart title="Requests per category" points={[]} emptyLabel="No data" />,
    )

    expect(screen.getByText('No data')).toBeInTheDocument()
    expect(container.querySelector('svg')).toBeNull()
    expect(container.querySelector('[data-slot="skeleton"]')).toBeNull()
  })

  it('keeps recharts out of the eager module so it lands in a separate chunk (AC-046)', () => {
    const wrapper = readSource('report-bar-chart.tsx')
    const impl = readSource('report-bar-chart-impl.tsx')

    expect(wrapper).not.toMatch(/from ["']recharts["']/)
    expect(wrapper).toMatch(
      /React\.lazy\(\s*\(\)\s*=>\s*import\(["']@\/components\/ui\/report-bar-chart-impl["']\)/,
    )
    expect(impl).toMatch(/from ["']recharts["']/)
    // The impl must only be reachable through the lazy boundary above.
    expect(impl).not.toMatch(
      /import\s+\{[^}]*ReportBarChart[^}]*\}\s+from ["']@\/components\/ui\/report-bar-chart["']/,
    )
  })

  it('uses theme CSS variables for color, never a hex literal', () => {
    const impl = readSource('report-bar-chart-impl.tsx')

    expect(impl).toMatch(/var\(--chart-1\)/)
    expect(impl).not.toMatch(/#[0-9a-fA-F]{3,8}\b/)
  })

  it('sizes the chart with responsive classes instead of a fixed pixel height', () => {
    const impl = readSource('report-bar-chart-impl.tsx')

    expect(impl).toMatch(/className="h-48 w-full sm:h-64"/)
    expect(impl).not.toMatch(/h-\[\d+px\]/)
  })

  it('lays the chart out horizontally (bars, not columns)', () => {
    const impl = readSource('report-bar-chart-impl.tsx')

    expect(impl).toMatch(/layout="vertical"/)
    expect(impl).toMatch(/<Bar\b/)
  })

  it('follows fractional data when decimals are allowed, instead of forcing whole-number ticks', async () => {
    const cents = [
      { label: 'A', value: 0.038 },
      { label: 'B', value: 0.03 },
    ]
    // jsdom draws no tick text, but the axis hands every tick value to formatValue.
    const money = vi.fn((value: number) => `$${value.toFixed(2)}`)
    render(<ReportBarChart title="Cost" points={cents} formatValue={money} allowDecimals />)

    await screen.findByRole('list')
    const axisValues = money.mock.calls.map(([value]) => value)

    expect(Math.max(...axisValues)).toBeLessThan(1)
  })
  describe('fitLabels', () => {
    const LONG = 'deepseek/deepseek-v4-flash-0731'
    const MANY = Array.from({ length: 9 }, (_, index) => ({ label: `${LONG}-${index}`, value: index + 1 }))
    const tickTexts = (container: HTMLElement) =>
      Array.from(container.querySelectorAll('.recharts-yAxis-tick-labels .recharts-cartesian-axis-tick-value')).map((node) => node.textContent)

    it('keeps the labels as they were by default', async () => {
      const { container } = render(<ReportBarChart title="Cost" points={MANY} />)
      await screen.findByRole('list')

      expect(tickTexts(container)).not.toContain(`${LONG}-0`.slice(0, 15) + '\u2026')
      expect(container.querySelector('[style*="min-height"]')).toBeNull()
    })

    it('shortens long labels on the right with an ellipsis and labels every category', async () => {
      const { container } = render(<ReportBarChart title="Cost" points={MANY} fitLabels />)
      await screen.findByRole('list')

      const ticks = tickTexts(container)
      expect(ticks).toHaveLength(9)
      for (const tick of ticks) {
        expect(tick).toBe('deepseek/deepseek-v4-\u2026')
      }
    })

    it('does not touch short labels and keeps the full name in the readout', async () => {
      const { container } = render(<ReportBarChart title="Cost" points={[...POINTS, MANY[0]]} fitLabels />)
      const list = await screen.findByRole('list')

      expect(tickTexts(container)).toContain('Consulenza')
      expect(within(list).getAllByRole('listitem')[3]).toHaveTextContent(`${MANY[0].label}: 1`)
    })

    it('shows the label given by formatLabel on the axis and the full name in the tooltip', async () => {
      const points = [
        { label: 'deepseek/deepseek-v4-flash-0731', value: 2 },
        { label: 'deepseek/deepseek-v4.1-flash-1017', value: 1 },
        { label: 'gpt-5.5', value: 1 },
      ]
      const { container } = render(
        <ReportBarChart title="Cost" points={points} fitLabels formatLabel={(label) => label.slice(label.indexOf('/') + 1)} />,
      )
      const list = await screen.findByRole('list')

      const ticks = tickTexts(container)
      expect(ticks).toEqual(['deepseek-v4-flash-0731', 'deepseek-v4.1-flash-1\u2026', 'gpt-5.5'])
      expect(new Set(ticks).size).toBe(3)
      expect(within(list).getAllByRole('listitem')[0]).toHaveTextContent('deepseek/deepseek-v4-flash-0731: 2')

      fireEvent.mouseMove(container.querySelector('.recharts-wrapper') ?? container, { clientX: 200, clientY: 20 })
      expect(await screen.findByText('deepseek/deepseek-v4-flash-0731', { selector: '.recharts-tooltip-label' })).toBeInTheDocument()
    })

    it('grows the chart with the number of categories', async () => {
      const { container } = render(<ReportBarChart title="Cost" points={MANY} fitLabels />)
      await screen.findByRole('list')

      expect(container.querySelector('[aria-hidden="true"]')).toHaveStyle({ minHeight: '284px' })
    })
  })
})
