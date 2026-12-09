import type { RequestDashboardCategory } from '@/features/request-management/dashboard-api'
import type { RequestReportCategory } from '@/features/request-management/report-api'
import {
  buildLeaderboard,
  type LeaderboardColumn,
  type LeaderboardRow,
} from '@/features/request-management/dashboard-leaderboard'

/** One column of the per-person view: one indicator of one category. */
export interface PersonTableColumn extends LeaderboardColumn {
  /** The indicator alone, for its color: `key` is unique across categories, this is not. */
  indicatorKey: string
}

/** A category heading spanning its own columns, in the report's order. */
export interface PersonTableGroup {
  key: string
  /** The category preceded by its parents ("APL - Orientamento specialistico"). */
  label: string
  columns: PersonTableColumn[]
}

export interface PersonTable {
  groups: PersonTableGroup[]
  /** One row per operator; `values`/`breakdowns` are keyed by `PersonTableColumn.key`. */
  rows: LeaderboardRow[]
}

/**
 * Column key of one indicator inside one category: an indicator appears in
 * every category that configures it, so the key alone would collide.
 */
export function personColumnKey(categoryKey: string, indicatorKey: string): string {
  return `${categoryKey}::${indicatorKey}`
}

/**
 * The per-person view (user request 2026-12-04): ONE row per operator, and for
 * every selected category as many columns as that category's operator ranking
 * has ("APL - N. Telefonate", "Apprendistato - N. Telefonate", ...). Built
 * from each category's own ranking, so the numbers are exactly the ones its
 * tab shows; an operator missing from a category has no requests there and
 * reads as 0. Categories without operator rows (`row_mode = total_only`) add
 * no column; null when none has any. A subcategory is headed after its parent
 * categories, from its report branch's `path_label`: side by side, "Orientamento
 * specialistico" alone would not say it belongs to APL.
 */
export function buildPersonTable(
  categories: RequestDashboardCategory[],
  branches: RequestReportCategory[],
  unassignedLabel: string | undefined,
): PersonTable | null {
  const rows = new Map<string, LeaderboardRow>()
  const pathLabels = new Map(branches.map((branch) => [branch.key, branch.path_label]))

  const groups = categories.flatMap((category) => {
    const leaderboard = buildLeaderboard(category.charts, unassignedLabel)
    if (leaderboard === null) {
      return []
    }

    for (const source of leaderboard.rows) {
      const row = rows.get(source.label) ?? { label: source.label, values: {}, breakdowns: {}, unassigned: source.unassigned }
      for (const [indicatorKey, value] of Object.entries(source.values)) {
        row.values[personColumnKey(category.key, indicatorKey)] = value
      }
      for (const [indicatorKey, breakdown] of Object.entries(source.breakdowns)) {
        row.breakdowns[personColumnKey(category.key, indicatorKey)] = breakdown
      }
      rows.set(source.label, row)
    }

    return [
      {
        key: category.key,
        label: pathLabels.get(category.key) ?? category.label,
        columns: leaderboard.columns.map((column) => ({
          ...column,
          key: personColumnKey(category.key, column.key),
          indicatorKey: column.key,
        })),
      },
    ]
  })

  return groups.length === 0 ? null : { groups, rows: [...rows.values()] }
}
