import { describe, expect, it } from 'vitest'
import { flattenTeamTree } from '@/features/time-entries/team/team-grid-rows'
import { buildTeamTree } from '@/features/time-entries/team/team-tree'
import type { TeamPulseMember } from '@/features/time-entries/types'

function member(id: number, name: string, managerIds: number[] = []): TeamPulseMember {
  return {
    user: { id, name, email: `${id}@example.test`, avatar_url: null },
    manager_ids: managerIds,
    job_roles: [],
    roles: [],
    business_functions: [],
    operational_site: null,
    coverage: { percentage: 0, working_days: 5, tracked_days: 0 },
    activity: { tracked_minutes: 0, tracked_days: 0, entry_count: 0, work_order_entry_count: 0, work_order_entry_percentage: null, missing_note_count: 0 },
    primary_cluster: null,
  }
}

describe('flattenTeamTree (user request 2026-12-15)', () => {
  it('lists each node after its manager, with the user ids of its branch as tree path', () => {
    const rows = flattenTeamTree(buildTeamTree([member(1, 'Anna'), member(2, 'Bruno', [1]), member(3, 'Carla', [2]), member(4, 'Dario', [1])]))

    expect(rows.map((row) => [row.key, row.path])).toEqual([
      ['1', ['1']],
      ['1/2', ['1', '2']],
      ['1/2/3', ['1', '2', '3']],
      ['1/4', ['1', '4']],
    ])
  })

  it('0166 AC-013: a member with two managers gets one row per branch, each with its own path', () => {
    const rows = flattenTeamTree(buildTeamTree([member(10, 'Aldo'), member(11, 'Bice'), member(12, 'Carlo', [10, 11])]))

    expect(rows.filter((row) => row.member.user.id === 12).map((row) => row.path)).toEqual([
      ['10', '12'],
      ['11', '12'],
    ])
  })

  it('returns no rows for an empty tree', () => {
    expect(flattenTeamTree([])).toEqual([])
  })
})
