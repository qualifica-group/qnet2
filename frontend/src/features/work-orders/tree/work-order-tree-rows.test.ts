import { describe, expect, it } from 'vitest'
import { buildTreeRows, deriveTreeMetrics, parseTreeStep } from '@/features/work-orders/tree/work-order-tree-rows'

const TOTALS = { work_orders: 4, revenue_cents: 200000, mol_cents: 150000, collected_cents: 50000, clients: 2 }

describe('deriveTreeMetrics (spec 0445 D-7)', () => {
  it('derives margin, collected share, to collect and ticket from the server sums', () => {
    expect(deriveTreeMetrics(TOTALS)).toEqual({
      workOrders: 4,
      clients: 2,
      revenue: 2000,
      mol: 1500,
      marginPct: 75,
      collected: 500,
      collectedPct: 25,
      toCollect: 1500,
      ticket: 500,
    })
  })

  it('leaves the ratios empty on zero revenue', () => {
    const metrics = deriveTreeMetrics({ ...TOTALS, revenue_cents: 0, mol_cents: 0, collected_cents: 0 })

    expect(metrics.marginPct).toBeNull()
    expect(metrics.collectedPct).toBeNull()
    expect(metrics.ticket).toBe(0)
    expect(metrics.toCollect).toBe(0)
  })

  it('leaves every amount empty when the server hides them', () => {
    const metrics = deriveTreeMetrics({ ...TOTALS, revenue_cents: null, mol_cents: null, collected_cents: null })

    expect(metrics).toMatchObject({ revenue: null, mol: null, marginPct: null, collected: null, collectedPct: null, toCollect: null, ticket: null })
    expect(metrics.workOrders).toBe(4)
  })
})

describe('buildTreeRows', () => {
  it('reads dimension, key and depth from the last path step and resolves the label', () => {
    const rows = buildTreeRows(
      [
        { ...TOTALS, path: ['work_phase:to_plan'], label: null },
        { ...TOTALS, path: ['work_phase:to_plan', 'registry:12'], label: 'Acme' },
      ],
      (dimension, key, label) => label ?? `${dimension}.${key}`,
    )

    expect(rows.map(({ id, depth, dimension, key, label }) => ({ id, depth, dimension, key, label }))).toEqual([
      { id: 'work_phase:to_plan', depth: 0, dimension: 'work_phase', key: 'to_plan', label: 'work_phase.to_plan' },
      { id: 'work_phase:to_plan/registry:12', depth: 1, dimension: 'registry', key: '12', label: 'Acme' },
    ])
  })

  it('parses the step of the N/D node', () => {
    expect(parseTreeStep('registry:none')).toEqual({ dimension: 'registry', key: 'none' })
  })
})
