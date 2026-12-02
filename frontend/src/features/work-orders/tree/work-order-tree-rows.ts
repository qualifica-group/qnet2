import type {
  WorkOrderTreeDimension,
  WorkOrderTreeNode,
  WorkOrderTreeTotals,
} from '@/features/work-orders/tree/work-order-tree-api'

const CENTS_PER_EURO = 100
const PERCENT = 100
const STEP_SEPARATOR = ':'
const ID_SEPARATOR = '/'

/** The fixed columns of a node (spec 0445, D-7): the server sums, the ratios derived here. */
export interface WorkOrderTreeMetrics {
  workOrders: number
  clients: number
  revenue: number | null
  mol: number | null
  marginPct: number | null
  collected: number | null
  collectedPct: number | null
  toCollect: number | null
  ticket: number | null
}

export interface WorkOrderTreeRow extends WorkOrderTreeMetrics {
  id: string
  path: string[]
  depth: number
  dimension: WorkOrderTreeDimension
  key: string
  label: string
}

/** Resolves the display name of a node: the server's entity name, a translated phase, or "N/D". */
export type WorkOrderTreeLabelResolver = (dimension: WorkOrderTreeDimension, key: string, label: string | null) => string

function toEuros(cents: number | null): number | null {
  return cents === null ? null : cents / CENTS_PER_EURO
}

/** a / b, or null when either is missing or b is zero (D-7: a division by zero stays empty). */
function ratio(numerator: number | null, denominator: number | null): number | null {
  return numerator === null || denominator === null || denominator === 0 ? null : numerator / denominator
}

function percentage(numerator: number | null, denominator: number | null): number | null {
  const value = ratio(numerator, denominator)
  return value === null ? null : value * PERCENT
}

export function deriveTreeMetrics(totals: WorkOrderTreeTotals): WorkOrderTreeMetrics {
  const revenue = toEuros(totals.revenue_cents)
  const mol = toEuros(totals.mol_cents)
  const collected = toEuros(totals.collected_cents)

  return {
    workOrders: totals.work_orders,
    clients: totals.clients,
    revenue,
    mol,
    marginPct: percentage(mol, revenue),
    collected,
    collectedPct: percentage(collected, revenue),
    toCollect: revenue === null || collected === null ? null : revenue - collected,
    ticket: ratio(revenue, totals.work_orders),
  }
}

/** `registry:12` -> its dimension and key. */
export function parseTreeStep(step: string): { dimension: WorkOrderTreeDimension; key: string } {
  const separator = step.indexOf(STEP_SEPARATOR)
  return {
    dimension: step.slice(0, separator) as WorkOrderTreeDimension,
    key: step.slice(separator + 1),
  }
}

/** The grid rows of the server nodes, in the same order (each parent before its children). */
export function buildTreeRows(nodes: readonly WorkOrderTreeNode[], labelFor: WorkOrderTreeLabelResolver): WorkOrderTreeRow[] {
  return nodes.map((node) => {
    const { dimension, key } = parseTreeStep(node.path[node.path.length - 1])
    return {
      id: node.path.join(ID_SEPARATOR),
      path: node.path,
      depth: node.path.length - 1,
      dimension,
      key,
      label: labelFor(dimension, key, node.label),
      ...deriveTreeMetrics(node),
    }
  })
}
