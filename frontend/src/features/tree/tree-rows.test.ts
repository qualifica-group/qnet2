import { describe, expect, it } from 'vitest'
import { buildTreeRows, deriveTreeMetrics, parseTreeStep, visibleTreeMetrics } from '@/features/tree/tree-rows'
import { WORK_ORDER_TREE_MODULE } from '@/features/work-orders/work-order-tree-config'
import { OPPORTUNITY_TREE_MODULE } from '@/features/opportunities/opportunity-tree-config'
import { QUOTE_TREE_MODULE } from '@/features/quotes/quote-tree-config'

// REQUIREMENT CHANGED (spec 0447, D-5): totals carry `count`, `clients` and `values`; each module derives its columns.
const TOTALS = { count: 4, clients: 2, values: { revenue_cents: 200000, mol_cents: 150000, collected_cents: 50000 } }
const HIDDEN = { ...TOTALS, values: { revenue_cents: null, mol_cents: null, collected_cents: null } }

describe('deriveTreeMetrics, Commesse (spec 0445 D-7)', () => {
  it('derives margin, collected share, to collect and ticket from the server sums', () => {
    expect(deriveTreeMetrics(TOTALS, WORK_ORDER_TREE_MODULE.metrics)).toEqual({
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
    const metrics = deriveTreeMetrics({ ...TOTALS, values: { revenue_cents: 0, mol_cents: 0, collected_cents: 0 } }, WORK_ORDER_TREE_MODULE.metrics)

    expect(metrics.marginPct).toBeNull()
    expect(metrics.collectedPct).toBeNull()
    expect(metrics.ticket).toBe(0)
    expect(metrics.toCollect).toBe(0)
  })

  it('keeps only the count columns when the server hides the amounts', () => {
    expect(visibleTreeMetrics(WORK_ORDER_TREE_MODULE.metrics, HIDDEN).map((metric) => metric.id)).toEqual(['workOrders', 'clients'])
  })
})

describe('deriveTreeMetrics, Opportunita and Offerte (spec 0447)', () => {
  it('derives the weighted probability and the ticket of the opportunities', () => {
    const totals = { count: 2, clients: 1, values: { estimated_cents: 200000, weighted_cents: 50000, quotes: 3 } }

    expect(deriveTreeMetrics(totals, OPPORTUNITY_TREE_MODULE.metrics)).toEqual({
      opportunities: 2,
      estimated: 2000,
      weighted: 500,
      probabilityPct: 25,
      quotes: 3,
      clients: 1,
      ticket: 1000,
    })
  })

  it('derives margin and acceptance of the quotes, and drops cost and margin when hidden', () => {
    const totals = { count: 4, clients: 3, values: { revenue_cents: 100000, cost_cents: 40000, margin_cents: 60000, accepted: 1 } }
    const hidden = { ...totals, values: { ...totals.values, cost_cents: null, margin_cents: null } }

    expect(deriveTreeMetrics(totals, QUOTE_TREE_MODULE.metrics)).toMatchObject({ marginPct: 60, acceptedPct: 25, ticket: 250 })
    expect(visibleTreeMetrics(QUOTE_TREE_MODULE.metrics, hidden).map((metric) => metric.id)).toEqual([
      'quotes',
      'revenue',
      'accepted',
      'acceptedPct',
      'clients',
      'ticket',
    ])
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
      WORK_ORDER_TREE_MODULE.metrics,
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
