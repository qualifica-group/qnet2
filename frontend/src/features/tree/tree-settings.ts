import { TREE_MAX_LEVELS, type TreeDimension } from '@/features/tree/tree-api'
import type { TreeModule, TreeSettings } from '@/features/tree/tree-config'

/**
 * One colour per level (user request 2026-12-01), from the chart tokens so they follow the theme:
 * the dot of "Livello N", of the path step and the bar of the tree rows. Literal classes for Tailwind.
 */
export const TREE_LEVEL_COLOR_CLASSES = ['bg-chart-1', 'bg-chart-2', 'bg-chart-3', 'bg-chart-4', 'bg-chart-5'] as const

export function treeLevelColorClass(depth: number): string {
  return TREE_LEVEL_COLOR_CLASSES[depth % TREE_LEVEL_COLOR_CLASSES.length]
}

/**
 * The levels after choosing `value` at `index`: null drops that level and the
 * ones after it; a dimension used by a later level leaves that level, since a
 * dimension appears once.
 */
export function setTreeLevel(levels: readonly TreeDimension[], index: number, value: TreeDimension | null): TreeDimension[] {
  if (value === null) {
    return levels.slice(0, Math.max(index, 1))
  }
  const next = [...levels.slice(0, index), value, ...levels.slice(index + 1)]
  return next.filter((dimension, position) => position <= index || dimension !== value)
}

/** The module's dimensions selectable at `index`: those not taken by an earlier level. */
export function selectableTreeDimensions(
  dimensions: readonly TreeDimension[],
  levels: readonly TreeDimension[],
  index: number,
): TreeDimension[] {
  const taken = new Set(levels.slice(0, index))
  return dimensions.filter((dimension) => !taken.has(dimension))
}

/** The settings kept in the browser, or the module's default when missing or no longer valid. */
export function parseTreeSettings(raw: string | null, module: Pick<TreeModule, 'dimensions' | 'metrics' | 'defaultSettings'>): TreeSettings {
  const fallback = module.defaultSettings
  try {
    const stored: unknown = raw === null ? null : JSON.parse(raw)
    if (typeof stored !== 'object' || stored === null) {
      return fallback
    }
    const { levels, sortField } = stored as Record<string, unknown>
    const isDimension = (value: unknown): value is TreeDimension =>
      typeof value === 'string' && (module.dimensions as readonly string[]).includes(value)
    const validLevels = Array.isArray(levels) ? [...new Set(levels.filter(isDimension))].slice(0, TREE_MAX_LEVELS) : []
    const validSort = typeof sortField === 'string' && module.metrics.some((metric) => metric.id === sortField)
    return {
      levels: validLevels.length > 0 ? validLevels : fallback.levels,
      sortField: validSort ? sortField : fallback.sortField,
    }
  } catch {
    return fallback
  }
}
