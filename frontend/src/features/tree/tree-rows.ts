import type { TreeDimension, TreeNode, TreeTotals } from '@/features/tree/tree-api'
import type { TreeMetric } from '@/features/tree/tree-config'

const STEP_SEPARATOR = ':'
const ID_SEPARATOR = '/'

/** A grid row of the tree: the node and its column values, by metric id. */
export interface TreeRow {
  id: string
  path: string[]
  depth: number
  dimension: TreeDimension
  key: string
  label: string
  metrics: Record<string, number | null>
}

/** Resolves the display name of a node: the server's entity name, a translated enum value, or "N/D". */
export type TreeLabelResolver = (dimension: TreeDimension, key: string, label: string | null) => string

export function deriveTreeMetrics(totals: TreeTotals, metrics: readonly TreeMetric[]): Record<string, number | null> {
  return Object.fromEntries(metrics.map((metric) => [metric.id, metric.derive(totals)]))
}

/** `registry:12` -> its dimension and key. */
export function parseTreeStep(step: string): { dimension: TreeDimension; key: string } {
  const separator = step.indexOf(STEP_SEPARATOR)
  return {
    dimension: step.slice(0, separator) as TreeDimension,
    key: step.slice(separator + 1),
  }
}

/** The grid rows of the server nodes, in the same order (each parent before its children). */
export function buildTreeRows(nodes: readonly TreeNode[], labelFor: TreeLabelResolver, metrics: readonly TreeMetric[]): TreeRow[] {
  return nodes.map((node) => {
    const { dimension, key } = parseTreeStep(node.path[node.path.length - 1])
    return {
      id: node.path.join(ID_SEPARATOR),
      path: node.path,
      depth: node.path.length - 1,
      dimension,
      key,
      label: labelFor(dimension, key, node.label),
      metrics: deriveTreeMetrics(node, metrics),
    }
  })
}

/** The metrics the actor may see: those whose server values are not hidden (null) in the total. */
export function visibleTreeMetrics(metrics: readonly TreeMetric[], total: TreeTotals | null): TreeMetric[] {
  return metrics.filter((metric) => (metric.values ?? []).every((value) => total?.values[value] !== null))
}
