/**
 * Team view of the segnatempo dashboard (spec 0122 D-10/AC-037/AC-038): title,
 * search and filters, expand/collapse-all, then the team table (user request
 * 2026-12-15: drawn like the personal view, the hierarchy kept as AG Grid tree
 * data). Mounted by the dashboard once `meta.team.can_view` is true.
 */

import { useCallback, useMemo, useState } from 'react'
import type { GridApi } from 'ag-grid-community'
import { ChevronsDownUp, ChevronsUpDown } from 'lucide-react'
import { useTranslation } from 'react-i18next'
import { Button } from '@/components/ui/button'
import {
  buildTeamTree,
  collectExpandableKeys,
  collectBusinessFunctionOptions,
  collectOperationalSiteOptions,
  filterMembersKeepingAncestorsAndDescendants,
  filterTeamMembers,
} from '@/features/time-entries/team/team-tree'
import { TeamGrid } from '@/features/time-entries/team/team-grid'
import { flattenTeamTree, type TeamGridRow } from '@/features/time-entries/team/team-grid-rows'
import { TeamPulseSkeleton } from '@/features/time-entries/team/team-pulse-skeleton'
import { TeamPulseToolbar } from '@/features/time-entries/team/team-pulse-toolbar'
import { useTeamFilters } from '@/features/time-entries/team/use-team-filters'
import { useTimeEntriesTeam } from '@/features/time-entries/team/use-time-entries-team'
import type { TeamPulseMember, TeamStatsParams } from '@/features/time-entries/types'

const EMPTY_MEMBERS: TeamPulseMember[] = []
const MESSAGE_CLASS = 'rounded-2xl border border-border bg-card px-4 py-8 text-center text-sm text-muted-foreground'

interface TimeEntriesTeamPulseProps {
  periodParams: TeamStatsParams
  currentUserId: number
  enabled: boolean
  onSelectMember: (member: TeamPulseMember) => void
}

export function TimeEntriesTeamPulse({
  periodParams,
  currentUserId,
  enabled,
  onSelectMember,
}: TimeEntriesTeamPulseProps) {
  const { t } = useTranslation()
  const query = useTimeEntriesTeam(periodParams, enabled)
  const teamFilters = useTeamFilters()

  const members = query.data?.items ?? EMPTY_MEMBERS
  const isFullList = query.data?.is_full_list ?? false
  const title = isFullList ? t('timeEntries.view.fullStructure') : t('timeEntries.view.team')

  const businessFunctionOptions = useMemo(() => collectBusinessFunctionOptions(members), [members])
  const operationalSiteOptions = useMemo(() => collectOperationalSiteOptions(members), [members])

  const filteredMembers = useMemo(
    () => filterTeamMembers(members, teamFilters.filters),
    [members, teamFilters.filters],
  )
  const tree = useMemo(
    () =>
      buildTeamTree(filterMembersKeepingAncestorsAndDescendants(filteredMembers, teamFilters.debouncedSearch)),
    [filteredMembers, teamFilters.debouncedSearch],
  )
  const rows = useMemo<TeamGridRow[]>(() => flattenTeamTree(tree), [tree])
  const hasBranches = useMemo(() => collectExpandableKeys(tree).length > 0, [tree])

  // The grid owns each row's open/closed state; this only remembers the last bulk command for its label.
  const [gridApi, setGridApi] = useState<GridApi<TeamGridRow> | null>(null)
  const [allCollapsed, setAllCollapsed] = useState(false)
  const isSearching = Boolean(teamFilters.debouncedSearch)

  const toggleAll = useCallback(() => {
    if (allCollapsed) {
      gridApi?.expandAll()
    } else {
      gridApi?.collapseAll()
    }
    setAllCollapsed(!allCollapsed)
  }, [allCollapsed, gridApi])
  // A grid mounted again (after an empty result) opens every branch, so the label starts over too.
  const handleGridApi = useCallback((api: GridApi<TeamGridRow>) => {
    setGridApi(api)
    setAllCollapsed(false)
  }, [])

  if (query.isLoading) {
    return <TeamPulseSkeleton />
  }

  if (query.isError) {
    return <p className={MESSAGE_CLASS}>{t('timeEntries.team.loadError')}</p>
  }

  const toggleAllLabel = allCollapsed ? t('timeEntries.dayCard.expandAll') : t('timeEntries.dayCard.collapseAll')

  return (
    <div className="space-y-4">
      <TeamPulseToolbar
        title={title}
        membersCount={members.length}
        searchInput={teamFilters.searchInput}
        onSearchInputChange={teamFilters.setSearchInput}
        businessFunctionOptions={businessFunctionOptions}
        operationalSiteOptions={operationalSiteOptions}
        filters={teamFilters.filters}
        onBusinessFunctionsChange={teamFilters.setBusinessFunctions}
        onOperationalSitesChange={teamFilters.setOperationalSites}
        onActivityChange={teamFilters.setActivity}
        onCoverageRangeChange={teamFilters.setCoverageRange}
        onReset={teamFilters.resetFilters}
        actions={
          hasBranches ? (
            <Button
              type="button"
              variant="outline"
              size="sm"
              className="gap-1.5"
              onClick={toggleAll}
              disabled={isSearching}
            >
              {allCollapsed ? (
                <ChevronsUpDown className="size-3.5" aria-hidden="true" />
              ) : (
                <ChevronsDownUp className="size-3.5" aria-hidden="true" />
              )}
              {toggleAllLabel}
            </Button>
          ) : null
        }
      />

      {rows.length === 0 ? (
        <p className={MESSAGE_CLASS}>{isSearching ? t('timeEntries.team.noMatch') : t('timeEntries.team.noMembers')}</p>
      ) : (
        <TeamGrid
          rows={rows}
          currentUserId={currentUserId}
          onSelectMember={onSelectMember}
          forceExpanded={isSearching}
          onGridApi={handleGridApi}
        />
      )}
    </div>
  )
}
