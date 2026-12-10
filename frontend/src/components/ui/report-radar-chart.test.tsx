import { readFileSync } from 'node:fs'
import path from 'node:path'
import * as React from 'react'
import { describe, expect, it, vi } from 'vitest'
import { render, screen, within } from '@testing-library/react'

import { ReportRadarChart, type ReportRadarChartPoint } from '@/components/ui/report-radar-chart'

// jsdom reports a 0x0 layout: only the sizing wrapper is replaced, the chart stays real.
vi.mock('recharts', async (importOriginal) => {
  const actual = await importOriginal<typeof import('recharts')>()

  return {
    ...actual,
    ResponsiveContainer: ({ children }: { children: React.ReactElement }) =>
      React.cloneElement(children as React.ReactElement<{ width: number; height: number }>, { width: 400, height: 300 }),
  }
})

const POINTS: ReportRadarChartPoint[] = [
  { label: 'Sales', value: 1.2 },
  { label: 'HR', value: 0.15 },
  { label: 'No function', value: 0.05 },
]

const readSource = (file: string) => readFileSync(path.resolve(__dirname, file), 'utf8')

describe('ReportRadarChart', () => {
  it('shows the skeleton until the lazy chunk resolves, then the svg', async () => {
    const { container } = render(<ReportRadarChart title="Cost per function" points={POINTS} />)

    expect(container.querySelector('[data-slot="skeleton"]')).toBeInTheDocument()
    await screen.findByRole('list')
    expect(container.querySelector('svg')).toBeInTheDocument()
  })

  it('renders the title as a heading and every point, the no-function one included, as sr-only text', async () => {
    render(<ReportRadarChart title="Cost per function" points={POINTS} formatValue={(value) => `$${value}`} />)

    expect(screen.getByRole('heading', { name: 'Cost per function' })).toBeInTheDocument()
    const list = await screen.findByRole('list')
    expect(list).toHaveClass('sr-only')
    expect(within(list).getAllByRole('listitem').map((item) => item.textContent)).toEqual([
      'Sales: $1.2',
      'HR: $0.15',
      'No function: $0.05',
    ])
  })

  it('adds no keyboard stop to a chart hidden from assistive technology', async () => {
    const { container } = render(<ReportRadarChart title="Cost per function" points={POINTS} />)

    await screen.findByRole('list')
    expect(container.querySelector('svg[tabindex]')).toBeNull()
  })

  it('shows a placeholder and loads no chart without points', () => {
    const { container } = render(<ReportRadarChart title="Cost per function" points={[]} emptyLabel="No data" />)

    expect(screen.getByText('No data')).toBeInTheDocument()
    expect(container.querySelector('svg')).toBeNull()
    expect(container.querySelector('[data-slot="skeleton"]')).toBeNull()
  })

  it('keeps recharts out of the eager module and colors with theme variables', () => {
    const wrapper = readSource('report-radar-chart.tsx')
    const impl = readSource('report-radar-chart-impl.tsx')

    expect(wrapper).not.toMatch(/from ["']recharts["']/)
    expect(wrapper).toMatch(/React\.lazy\(\s*\(\)\s*=>\s*import\(["']@\/components\/ui\/report-radar-chart-impl["']\)/)
    expect(impl).toMatch(/from ["']recharts["']/)
    expect(impl).toMatch(/var\(--chart-1\)/)
    expect(impl).not.toMatch(/#[0-9a-fA-F]{3,8}\b/)
  })
})
