import {
  WORK_ORDER_TREE_DIMENSIONS,
  WORK_ORDER_TREE_MAX_LEVELS,
  type WorkOrderTreeDimension,
} from '@/features/work-orders/tree/work-order-tree-api'
import type { WorkOrderTreeMetrics } from '@/features/work-orders/tree/work-order-tree-rows'

/**
 * One colour per level (user request 2026-12-01), from the chart tokens so they follow the theme:
 * the dot of "Livello N", of the path step and the bar of the tree rows. Literal classes for Tailwind.
 */
export const WORK_ORDER_TREE_LEVEL_COLOR_CLASSES = ['bg-chart-1', 'bg-chart-2', 'bg-chart-3', 'bg-chart-4', 'bg-chart-5'] as const

export function treeLevelColorClass(depth: number): string {
  return WORK_ORDER_TREE_LEVEL_COLOR_CLASSES[depth % WORK_ORDER_TREE_LEVEL_COLOR_CLASSES.length]
}

/** The columns the tree can be sorted by ("Ordina per"), in the column order. */
export const WORK_ORDER_TREE_SORT_FIELDS = [
  'workOrders',
  'revenue',
  'mol',
  'marginPct',
  'collected',
  'collectedPct',
  'toCollect',
  'clients',
  'ticket',
] as const satisfies readonly (keyof WorkOrderTreeMetrics)[]

export type WorkOrderTreeSortField = (typeof WORK_ORDER_TREE_SORT_FIELDS)[number]

/** The columns shown only to whoever sees the amounts (spec 0445, D-11). */
export const WORK_ORDER_TREE_AMOUNT_FIELDS: ReadonlySet<WorkOrderTreeSortField> = new Set([
  'revenue',
  'mol',
  'marginPct',
  'collected',
  'collectedPct',
  'toCollect',
  'ticket',
])

export interface WorkOrderTreeSettings {
  levels: WorkOrderTreeDimension[]
  sortField: WorkOrderTreeSortField
}

/** The fixed combinations offered as one-click presets (D-13). */
export const WORK_ORDER_TREE_PRESETS: readonly (readonly WorkOrderTreeDimension[])[] = [
  ['business_function', 'supervisor'],
  ['business_function', 'registry'],
  ['company', 'business_function'],
  ['supervisor', 'registry'],
  ['work_phase', 'workflow_status'],
  ['registry', 'work_phase'],
  ['business_function', 'supervisor', 'registry'],
]

export const DEFAULT_WORK_ORDER_TREE_SETTINGS: WorkOrderTreeSettings = {
  levels: ['business_function', 'supervisor', 'registry'],
  sortField: 'revenue',
}

/**
 * The levels after choosing `value` at `index`: null drops that level and the
 * ones after it; a dimension used by a later level leaves that level, since a
 * dimension appears once.
 */
export function setTreeLevel(
  levels: readonly WorkOrderTreeDimension[],
  index: number,
  value: WorkOrderTreeDimension | null,
): WorkOrderTreeDimension[] {
  if (value === null) {
    return levels.slice(0, Math.max(index, 1))
  }
  const next = [...levels.slice(0, index), value, ...levels.slice(index + 1)]
  return next.filter((dimension, position) => position <= index || dimension !== value)
}

/** The dimensions selectable at `index`: those not taken by an earlier level. */
export function selectableTreeDimensions(levels: readonly WorkOrderTreeDimension[], index: number): WorkOrderTreeDimension[] {
  const taken = new Set(levels.slice(0, index))
  return WORK_ORDER_TREE_DIMENSIONS.filter((dimension) => !taken.has(dimension))
}

function isDimension(value: unknown): value is WorkOrderTreeDimension {
  return typeof value === 'string' && (WORK_ORDER_TREE_DIMENSIONS as readonly string[]).includes(value)
}

function isSortField(value: unknown): value is WorkOrderTreeSortField {
  return typeof value === 'string' && (WORK_ORDER_TREE_SORT_FIELDS as readonly string[]).includes(value)
}

/** The settings kept in the browser, or the default when missing or no longer valid. */
export function parseWorkOrderTreeSettings(raw: string | null): WorkOrderTreeSettings {
  try {
    const stored: unknown = raw === null ? null : JSON.parse(raw)
    if (typeof stored !== 'object' || stored === null) {
      return DEFAULT_WORK_ORDER_TREE_SETTINGS
    }
    const { levels, sortField } = stored as Record<string, unknown>
    const validLevels = Array.isArray(levels) ? [...new Set(levels.filter(isDimension))].slice(0, WORK_ORDER_TREE_MAX_LEVELS) : []
    return {
      levels: validLevels.length > 0 ? validLevels : DEFAULT_WORK_ORDER_TREE_SETTINGS.levels,
      sortField: isSortField(sortField) ? sortField : DEFAULT_WORK_ORDER_TREE_SETTINGS.sortField,
    }
  } catch {
    return DEFAULT_WORK_ORDER_TREE_SETTINGS
  }
}
