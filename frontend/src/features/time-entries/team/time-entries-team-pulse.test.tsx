import { beforeAll, beforeEach, describe, expect, it, vi } from 'vitest'
import type { ComponentType, ReactNode } from 'react'
import { fireEvent, render, screen, waitFor, within } from '@testing-library/react'
import { QueryClient, QueryClientProvider } from '@tanstack/react-query'
import type { ColDef, ICellRendererParams } from 'ag-grid-community'
import i18n from '@/i18n'
import { TooltipProvider } from '@/components/ui/tooltip'
import { TimeEntriesTeamPulse } from '@/features/time-entries/team/time-entries-team-pulse'
import type { TeamGridRow } from '@/features/time-entries/team/team-grid-rows'
import type { TeamPulse, TeamPulseMember } from '@/features/time-entries/types'

/**
 * Spec 0122 AC-037/AC-038: click selects a member, the actor's own row is inert.
 * REQUIREMENT CHANGED (user request 2026-12-15): the team view is a table with
 * the hierarchy as AG Grid tree data, no longer a tree of buttons; the activity
 * figures of spec 0460 D-6 are its columns.
 */

const fetchTimeEntriesTeamMock = vi.fn()
const gridApi = vi.hoisted(() => ({ expandAll: vi.fn(), collapseAll: vi.fn() }))

vi.mock('@/features/time-entries/api', () => ({
  fetchTimeEntriesTeam: (...args: unknown[]) => fetchTimeEntriesTeamMock(...args),
}))

vi.mock('@/components/data-table/ag-grid-setup', () => ({ setupAgGrid: () => {} }))
vi.mock('@/features/appearance/ui-scale-context', () => ({ useUiScale: () => ({ factor: 1 }) }))

type CellRenderer = (params: ICellRendererParams<TeamGridRow>) => ReactNode

// AG Grid stands in as a plain table that still invokes the real tree-column inner renderer and every
// column's real cell renderer with the grid context, and forwards a row click (period table convention).
vi.mock('ag-grid-react', async () => {
  const { useEffect } = await import('react')
  return {
    AgGridReact: ({
      rowData,
      columnDefs,
      autoGroupColumnDef,
      context,
      onRowClicked,
      onGridReady,
    }: {
      rowData: TeamGridRow[]
      columnDefs: ColDef<TeamGridRow>[]
      autoGroupColumnDef: ColDef<TeamGridRow>
      context: unknown
      onRowClicked?: (event: { data: TeamGridRow; event: Event }) => void
      onGridReady?: (event: { api: typeof gridApi }) => void
    }) => {
      // AG Grid fires grid-ready once per grid, not on every render.
      // eslint-disable-next-line react-hooks/exhaustive-deps
      useEffect(() => onGridReady?.({ api: gridApi }), [])
      const Inner = autoGroupColumnDef.cellRendererParams.innerRenderer as ComponentType<ICellRendererParams<TeamGridRow>>
      return (
        <table>
          <thead>
            <tr>
              <th>{autoGroupColumnDef.headerName}</th>
              {columnDefs.map((def) => (
                <th key={def.colId}>{def.headerName}</th>
              ))}
            </tr>
          </thead>
          <tbody>
            {rowData.map((row) => {
              const params = { data: row, context } as ICellRendererParams<TeamGridRow>
              return (
                <tr data-path={row.path.join('/')} key={row.key} onClick={(event) => onRowClicked?.({ data: row, event: event.nativeEvent })}>
                  <td>
                    <Inner {...params} />
                  </td>
                  {columnDefs.map((def) => (
                    <td key={def.colId}>{(def.cellRenderer as CellRenderer)(params)}</td>
                  ))}
                </tr>
              )
            })}
          </tbody>
        </table>
      )
    },
  }
})

function member(overrides: Partial<TeamPulseMember> & { id: number; name: string }): TeamPulseMember {
  const { id, name, ...rest } = overrides
  return {
    user: { id, name, email: `${name}@example.test`, avatar_url: null },
    manager_ids: [],
    job_roles: [],
    roles: [],
    business_functions: [],
    operational_site: null,
    coverage: { percentage: 60, working_days: 5, tracked_days: 3 },
    activity: { tracked_minutes: 0, tracked_days: 0, entry_count: 0, work_order_entry_count: 0, work_order_entry_percentage: null, missing_note_count: 0 },
    primary_cluster: null,
    ...rest,
  }
}

function renderTeamPulse(items: TeamPulseMember[], onSelectMember = vi.fn()) {
  fetchTimeEntriesTeamMock.mockResolvedValue({ is_full_list: true, items } satisfies TeamPulse)
  const client = new QueryClient({ defaultOptions: { queries: { retry: false } } })
  render(
    <QueryClientProvider client={client}>
      <TooltipProvider>
        <TimeEntriesTeamPulse
          periodParams={{ period_preset: 'week' }}
          currentUserId={1}
          enabled
          onSelectMember={onSelectMember}
        />
      </TooltipProvider>
    </QueryClientProvider>,
  )
  return { onSelectMember }
}

function rowOf(name: string): HTMLElement {
  return screen.getByText(name).closest('tr') as HTMLElement
}

beforeAll(async () => {
  await i18n.changeLanguage('en')
})

beforeEach(() => {
  fetchTimeEntriesTeamMock.mockReset()
  gridApi.expandAll.mockReset()
  gridApi.collapseAll.mockReset()
})

describe('TimeEntriesTeamPulse', () => {
  it('renders the full structure as a table, each subordinate under its manager path', async () => {
    renderTeamPulse([
      member({ id: 1, name: 'Anna Ceo' }),
      member({ id: 2, name: 'Bruno Manager', manager_ids: [1] }),
      member({ id: 3, name: 'Carla Staff', manager_ids: [2] }),
    ])

    expect(await screen.findByText('Anna Ceo')).toBeInTheDocument()
    expect(screen.getByText('Full structure')).toBeInTheDocument()
    expect(screen.getByRole('columnheader', { name: 'Person' })).toBeInTheDocument()
    expect(rowOf('Anna Ceo')).toHaveAttribute('data-path', '1')
    expect(rowOf('Bruno Manager')).toHaveAttribute('data-path', '1/2')
    expect(rowOf('Carla Staff')).toHaveAttribute('data-path', '1/2/3')
  })

  it('spec 0271 AC-015: shows the member job role names in their column', async () => {
    renderTeamPulse([
      member({ id: 1, name: 'Anna Ceo' }),
      member({ id: 2, name: 'Bruno Manager', manager_ids: [1], job_roles: ['Analyst', 'Developer'] }),
    ])

    expect(await screen.findByText('Analyst, Developer')).toBeInTheDocument()
    expect(screen.getByRole('columnheader', { name: 'Job roles' })).toBeInTheDocument()
  })

  it('spec 0460 D-6: shows hours, days, entries, entries on a work order with the share and the notes to complete', async () => {
    renderTeamPulse([
      member({ id: 1, name: 'Anna Ceo' }),
      member({
        id: 2,
        name: 'Bruno Manager',
        manager_ids: [1],
        activity: { tracked_minutes: 450, tracked_days: 4, entry_count: 9, work_order_entry_count: 6, work_order_entry_percentage: 67, missing_note_count: 2 },
      }),
    ])

    const row = within(await screen.findByText('Bruno Manager').then((name) => name.closest('tr') as HTMLElement))
    expect(row.getByText('7h 30m')).toBeInTheDocument()
    expect(row.getByText('4')).toBeInTheDocument()
    expect(row.getByText('9')).toBeInTheDocument()
    expect(row.getByText('6 (67%)')).toBeInTheDocument()
    expect(row.getByText('2')).toBeInTheDocument()
    expect(row.getByText('60%')).toBeInTheDocument()
  })

  it('does not select the current user own row, and gives it no open button', async () => {
    const { onSelectMember } = renderTeamPulse([
      member({ id: 1, name: 'Anna Ceo' }),
      member({ id: 2, name: 'Bruno Manager', manager_ids: [1] }),
    ])

    fireEvent.click(await screen.findByText('Anna Ceo'))

    expect(onSelectMember).not.toHaveBeenCalled()
    expect(screen.queryByRole('button', { name: 'Open the time entries of Anna Ceo' })).not.toBeInTheDocument()
  })

  it('selects the member of a clicked row, and once through its open button', async () => {
    const target = member({ id: 2, name: 'Bruno Manager', manager_ids: [1] })
    const { onSelectMember } = renderTeamPulse([member({ id: 1, name: 'Anna Ceo' }), target])

    fireEvent.click(await screen.findByText('Bruno Manager'))
    expect(onSelectMember).toHaveBeenCalledWith(target)

    onSelectMember.mockClear()
    fireEvent.click(screen.getByRole('button', { name: 'Open the time entries of Bruno Manager' }))
    expect(onSelectMember).toHaveBeenCalledTimes(1)
    expect(onSelectMember).toHaveBeenCalledWith(target)
  })

  it('AC-013: a member with two managers appears once under each of them', async () => {
    renderTeamPulse([
      member({ id: 10, name: 'Aldo A' }),
      member({ id: 11, name: 'Bice B' }),
      member({ id: 12, name: 'Carlo Shared', manager_ids: [10, 11] }),
    ])

    const rows = (await screen.findAllByText('Carlo Shared')).map((name) => name.closest('tr'))
    expect(rows.map((row) => row?.getAttribute('data-path'))).toEqual(['10/12', '11/12'])
  })

  it('collapses then expands every branch with the bulk command', async () => {
    renderTeamPulse([member({ id: 1, name: 'Anna Ceo' }), member({ id: 2, name: 'Bruno Manager', manager_ids: [1] })])

    fireEvent.click(await screen.findByRole('button', { name: 'Collapse all' }))
    expect(gridApi.collapseAll).toHaveBeenCalledTimes(1)

    fireEvent.click(screen.getByRole('button', { name: 'Expand all' }))
    expect(gridApi.expandAll).toHaveBeenCalledTimes(1)
  })

  it('shows the empty-team message when the API returns no members', async () => {
    renderTeamPulse([])

    expect(await screen.findByText('No team members in the current period.')).toBeInTheDocument()
  })

  it('shows the load-error message when the query fails', async () => {
    fetchTimeEntriesTeamMock.mockRejectedValue(new Error('network error'))
    const client = new QueryClient({ defaultOptions: { queries: { retry: false } } })
    render(
      <QueryClientProvider client={client}>
        <TooltipProvider>
          <TimeEntriesTeamPulse periodParams={{}} currentUserId={1} enabled onSelectMember={vi.fn()} />
        </TooltipProvider>
      </QueryClientProvider>,
    )

    await waitFor(() => expect(screen.getByText('Unable to load team data.')).toBeInTheDocument())
  })
})
