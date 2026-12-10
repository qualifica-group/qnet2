import { readFileSync } from 'node:fs'
import path from 'node:path'
import * as React from 'react'
import { describe, expect, it, vi } from 'vitest'
import { render, screen, within } from '@testing-library/react'

import { ReportStackedColumnChart, type ReportStackedColumnSeries } from '@/components/ui/report-stacked-column-chart'

// jsdom reports a 0x0 layout: only the sizing wrapper is replaced, the chart stays real.
vi.mock('recharts', async (importOriginal) => {
  const actual = await importOriginal<typeof import('recharts')>()

  return {
    ...actual,
    ResponsiveContainer: ({ children }: { children: React.ReactElement }) =>
      React.cloneElement(children as React.ReactElement<{ width: number; height: number }>, { width: 400, height: 200 }),
  }
})

const CATEGORIES = ['2026-11-01', '2026-11-02']
const SERIES: ReportStackedColumnSeries[] = [
  { key: 'completed', label: 'Completed', values: [3, 0] },
  { key: 'failed', label: 'Failed', values: [1, 2] },
]

const readSource = (file: string) => readFileSync(path.resolve(__dirname, file), 'utf8')

describe('ReportStackedColumnChart', () => {
  it('renders the title as a heading and every category with every series as sr-only text', async () => {
    render(<ReportStackedColumnChart title="Requests per day" categories={CATEGORIES} series={SERIES} />)

    expect(screen.getByRole('heading', { name: 'Requests per day' })).toBeInTheDocument()
    const list = await screen.findByRole('list')
    expect(list).toHaveClass('sr-only')
    expect(within(list).getAllByRole('listitem').map((item) => item.textContent)).toEqual([
      '2026-11-01: Completed 3, Failed 1',
      '2026-11-02: Completed 0, Failed 2',
    ])
  })

  it('draws an svg once the lazy chunk resolves', async () => {
    const { container } = render(<ReportStackedColumnChart title="Requests per day" categories={CATEGORIES} series={SERIES} />)

    await screen.findByRole('list')
    expect(container.querySelector('svg')).toBeInTheDocument()
  })

  it('keeps the values of a series whose key is the name of the category field', async () => {
    render(<ReportStackedColumnChart title="Requests" categories={CATEGORIES} series={[{ key: 'category', label: 'Mine', values: [5, 6] }]} />)

    const list = await screen.findByRole('list')
    expect(within(list).getAllByRole('listitem').map((item) => item.textContent)).toEqual(['2026-11-01: Mine 5', '2026-11-02: Mine 6'])
  })

  it('adds no keyboard stop to a chart hidden from assistive technology', async () => {
    const { container } = render(<ReportStackedColumnChart title="Requests per day" categories={CATEGORIES} series={SERIES} />)

    await screen.findByRole('list')
    expect(container.querySelector('svg[tabindex]')).toBeNull()
  })

  it('shows a placeholder and loads no chart without categories or series', () => {
    const { container } = render(
      <ReportStackedColumnChart title="Requests per day" categories={[]} series={SERIES} emptyLabel="No data" />,
    )

    expect(screen.getByText('No data')).toBeInTheDocument()
    expect(container.querySelector('svg')).toBeNull()
  })

  it('keeps recharts out of the eager module, stacks the bars and colors with theme variables', () => {
    const wrapper = readSource('report-stacked-column-chart.tsx')
    const impl = readSource('report-stacked-column-chart-impl.tsx')

    expect(wrapper).not.toMatch(/from ["']recharts["']/)
    expect(wrapper).toMatch(/React\.lazy\(\s*\(\)\s*=>\s*import\(["']@\/components\/ui\/report-stacked-column-chart-impl["']\)/)
    expect(impl).toMatch(/from ["']recharts["']/)
    expect(impl).toMatch(/stackId/)
    expect(impl).not.toMatch(/#[0-9a-fA-F]{3,8}\b/)
  })
})
