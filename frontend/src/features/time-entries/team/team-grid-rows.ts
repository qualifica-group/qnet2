/**
 * Rows of the team table (user request 2026-12-15: the team and full-structure
 * views read as a table, like the personal view). The tree built by
 * `buildTeamTree` is flattened into AG Grid tree-data rows: each node keeps its
 * path key as row id and the user ids along that path as `path`, so a member
 * with several managers still appears once under each of them (0166 D-7).
 */

import type { TeamTreeNode } from '@/features/time-entries/team/team-tree'
import type { TeamPulseMember } from '@/features/time-entries/types'

export interface TeamGridRow {
  /** Path key of the node (`managerId/userId`), unique per branch. */
  key: string
  /** User ids from the root to this node: AG Grid's `getDataPath`. */
  path: string[]
  member: TeamPulseMember
}

export function flattenTeamTree(nodes: TeamTreeNode[]): TeamGridRow[] {
  return nodes.flatMap((node) => [
    { key: node.key, path: node.key.split('/'), member: node.member },
    ...flattenTeamTree(node.children),
  ])
}
