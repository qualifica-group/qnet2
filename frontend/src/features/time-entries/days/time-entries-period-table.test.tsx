import { beforeAll, beforeEach, describe, expect, it, vi } from 'vitest'
import type { ComponentProps, ComponentType, ReactNode } from 'react'
import { fireEvent, render, screen, waitFor, within } from '@testing-library/react'
import { QueryClient, QueryClientProvider } from '@tanstack/react-query'
import type { ColDef, ICellRendererParams } from 'ag-grid-community'
import i18n from '@/i18n'
import { TooltipProvider } from '@/components/ui/tooltip'
import { TimeEntriesPeriodTable } from '@/features/time-entries/days/time-entries-period-table'
import { periodRowId, type PeriodRow } from '@/features/time-entries/days/time-entry-period-rows'
import { buildTimeEntryColumns } from '@/features/time-entries/days/time-entry-entries-columns'
import { useDayCollapse } from '@/features/time-entries/days/use-day-collapse'
import type { DaySummary, TimeEntry } from '@/features/time-entries/types'

// Enterprise bootstrap is a module-load side effect irrelevant to this suite.
vi.mock('@/components/data-table/ag-grid-setup', () => ({ setupAgGrid: () => {} }))

vi.mock('@/features/appearance/ui-scale-context', () => ({ useUiScale: () => ({ factor: 1 }) }))

vi.mock('@/features/time-entries/api', () => ({
  updateTimeEntry: vi.fn(),
  deleteTimeEntry: vi.fn(),
  saveTimeEntryDayNote: vi.fn(),
}))

vi.mock('@/features/task-types/for-select-api', () => ({
  fetchTaskTypesForSelect: () =>
    Promise.resolve({
      items: [
        { id: 3, label: 'Chiamata', meta: { color: 'blue', icon: 'phone' } },
        { id: 4, label: 'Ticket', meta: { color: 'red', icon: null } },
      ],
      export_link: null,
      pagination: { total: 2, offset: 0, limit: 100, total_pages: 1 },
    }),
}))

// AG Grid stands in as a plain semantic table that still invokes the real
// `cellRenderer` of every colDef and the real full-width renderer (same
// convention as `opportunity-quotes-detail-renderer.test.tsx`) — so AC-036's
// gating is asserted against the actual cell renderers, not a stub.
// REQUIREMENT CHANGED (user request 2026-12-14): the rows are `PeriodRow`, a day header and an open note are
// both full-width rows.
vi.mock('ag-grid-react', () => ({
  AgGridReact: ({
    columnDefs,
    rowData,
    fullWidthCellRenderer: FullWidthRow,
  }: {
    columnDefs: ColDef<PeriodRow>[]
    rowData: PeriodRow[]
    fullWidthCellRenderer: ComponentType<ICellRendererParams<PeriodRow>>
  }) => (
    <table>
      <thead>
        <tr>
          {columnDefs.map((def) => (
            <th key={def.colId}>{def.headerName}</th>
          ))}
        </tr>
      </thead>
      <tbody>
        {rowData.map((row) => (
          <tr key={periodRowId(row)}>
            {row.kind !== 'entry' ? (
              <td colSpan={columnDefs.length}>
                <FullWidthRow {...({ data: row } as ICellRendererParams<PeriodRow>)} />
              </td>
            ) : (
              columnDefs.map((def) => (
                <td key={def.colId}>
                  {def.cellRenderer
                    ? (def.cellRenderer as (params: ICellRendererParams<PeriodRow>) => ReactNode)({
                        data: row,
                      } as ICellRendererParams<PeriodRow>)
                    : null}
                </td>
              ))
            )}
          </tr>
        ))}
      </tbody>
    </table>
  ),
}))

function wrapper() {
  const client = new QueryClient({ defaultOptions: { queries: { retry: false } } })
  return ({ children }: { children: ReactNode }) => (
    <QueryClientProvider client={client}>
      <TooltipProvider>{children}</TooltipProvider>
    </QueryClientProvider>
  )
}

function entry(overrides: Partial<TimeEntry> = {}): TimeEntry {
  return {
    id: 1,
    user: { id: 1, name: 'Mario' },
    date: '2026-09-14',
    title: 'Chiamata cliente',
    task_type: { id: 3, name: 'Chiamata', color: 'blue', icon: 'phone' },
    // REQUIREMENT CHANGED (spec 0460): task_category is part of the entry contract.
    task_category: null,
    start_time: '09:00',
    end_time: '09:30',
    minutes: 30,
    notes: null,
    registry: null,
    opportunity: null,
    work_order: null,
    task: null,
    // REQUIREMENT CHANGED (spec 0462): owns_task is part of the entry contract.
    owns_task: false,
    work_order_stage: null,
    created_at: '',
    updated_at: '',
    permissions: { view: true, update: true, delete: true },
    ...overrides,
  }
}

function daySummary(overrides: Partial<DaySummary> = {}): DaySummary {
  return {
    date: '2026-09-14',
    weekday: 1,
    is_holiday: false,
    is_non_working_day: false,
    is_active: true,
    target_minutes: 480,
    total_minutes: 30,
    utilization_percentage: 6.25,
    status: 'under_target',
    day_note: null,
    absences: [],
    closure: null,
    entries: [],
    ...overrides,
  }
}

type PeriodTableProps = ComponentProps<typeof TimeEntriesPeriodTable>

/** The table with the collapse state the day list gives it in the app (REQUIREMENT CHANGED: it is a prop now). */
function PeriodTable(props: Omit<PeriodTableProps, 'collapsedDates' | 'onToggleDay'>) {
  const { collapsedDates, toggleDay } = useDayCollapse(props.days)
  return <TimeEntriesPeriodTable {...props} collapsedDates={collapsedDates} onToggleDay={toggleDay} />
}

/** One day holding `entries`: the voci behave the same whichever day they sit in. */
function OneDayTable({
  entries,
  ...props
}: Omit<PeriodTableProps, 'days' | 'onCreateForDate' | 'collapsedDates' | 'onToggleDay'> & { entries: TimeEntry[] }) {
  return <PeriodTable days={[daySummary({ entries })]} onCreateForDate={vi.fn()} {...props} />
}

/** Opens a Radix `DropdownMenu`: its trigger opens on `pointerdown`, not `click`. */
function openMenu(trigger: HTMLElement) {
  fireEvent.pointerDown(trigger, { button: 0, ctrlKey: false })
}

beforeAll(async () => {
  await i18n.changeLanguage('en')
})

beforeEach(() => {
  vi.clearAllMocks()
})

describe('TimeEntriesPeriodTable row gating (AC-036)', () => {
  // REQUIREMENT CHANGED (user request 2026-12-15): the title and Open follow `permissions.view`, not `canWrite`.
  it('without canWrite, keeps only Open in the row menu and the title still opens the entry', () => {
    const onEditEntry = vi.fn()
    const Wrapper = wrapper()
    render(<OneDayTable canViewCost={false} canWrite={false} entries={[entry()]} onEditEntry={onEditEntry} />, {
      wrapper: Wrapper,
    })

    expect(screen.getByRole('button', { name: 'Change type' })).toBeDisabled()
    fireEvent.click(screen.getByRole('button', { name: 'Chiamata cliente' }))
    expect(onEditEntry).toHaveBeenCalledWith(1)

    openMenu(screen.getByRole('button', { name: 'Actions' }))
    const menu = screen.getByRole('menu')
    expect(within(menu).getByText('Open')).toBeInTheDocument()
    expect(within(menu).queryByText('Delete')).not.toBeInTheDocument()
  })

  it("hides the row actions menu when the entry's own permissions deny update/delete, even with canWrite true", () => {
    const Wrapper = wrapper()
    render(
      <OneDayTable
        canViewCost={false}
        canWrite
        entries={[entry({ permissions: { view: false, update: false, delete: false } })]}
        onEditEntry={vi.fn()}
      />,
      { wrapper: Wrapper },
    )

    expect(screen.queryByRole('button', { name: 'Actions' })).not.toBeInTheDocument()
    expect(screen.getByRole('button', { name: 'Change type' })).toBeDisabled()
    expect(screen.getByRole('button', { name: 'Chiamata cliente' })).toBeDisabled()
  })

  it('shows a working row actions menu (Open/Delete) when canWrite is true and the entry allows it', () => {
    const onEditEntry = vi.fn()
    const Wrapper = wrapper()
    render(<OneDayTable canViewCost={false} canWrite entries={[entry()]} onEditEntry={onEditEntry} />, {
      wrapper: Wrapper,
    })

    const actionsTrigger = screen.getByRole('button', { name: 'Actions' })
    openMenu(actionsTrigger)
    const menu = screen.getByRole('menu')
    expect(within(menu).getByText('Open')).toBeInTheDocument()
    expect(within(menu).getByText('Delete')).toBeInTheDocument()

    fireEvent.click(within(menu).getByText('Open'))
    expect(onEditEntry).toHaveBeenCalledWith(1)
  })

  it('enables the type-change dropdown, listing the task type options, when canWrite is true', async () => {
    const Wrapper = wrapper()
    render(<OneDayTable canViewCost={false} canWrite entries={[entry()]} onEditEntry={vi.fn()} />, {
      wrapper: Wrapper,
    })

    // Options load asynchronously (`useTimeEntryTaskTypeOptions`); the button
    // starts disabled and enables once the fetch resolves.
    await waitFor(() => expect(screen.getByRole('button', { name: 'Change type' })).not.toBeDisabled())
    const typeTrigger = screen.getByRole('button', { name: 'Change type' })

    openMenu(typeTrigger)
    const menu = screen.getByRole('menu')
    expect(within(menu).getByText('Chiamata')).toBeInTheDocument()
    expect(within(menu).getByText('Ticket')).toBeInTheDocument()
  })
})

describe('TimeEntriesPeriodTable columns and title (user request 2026-11-19)', () => {
  it('lets every data column be resized and moved, keeping the actions column fixed and first', () => {
    const columns = buildTimeEntryColumns({
      canWrite: true,
      canViewCost: false,
      expandedNoteIds: new Set<number>(),
      onToggleNote: vi.fn(),
      taskTypeOptions: [],
      onEditEntry: vi.fn(),
      onChangeType: vi.fn(),
      onRequestDelete: vi.fn(),
      t: (key) => key,
    })

    const resizable = Object.fromEntries(columns.map((column) => [column.colId, column.resizable]))
    expect(resizable).toEqual({
      actions: false,
      title: true,
      category: true,
      duration: true,
      workOrder: true,
      opportunity: true,
      registry: true,
    })
    const movable = columns.filter((column) => column.suppressMovable !== true).map((column) => column.colId)
    // REQUIREMENT CHANGED (user request 2026-12-15): no Orario and Task columns, the schedule is the duration's tooltip.
    expect(movable).toEqual(['title', 'category', 'duration', 'workOrder', 'opportunity', 'registry'])
    expect(columns[0]).toMatchObject({ colId: 'actions', lockPosition: 'left', pinned: 'left' })
    // `flex`/`width` would be re-pushed on a columnDefs rebuild and undo a drag.
    expect(columns.some((column) => column.flex !== undefined)).toBe(false)
  })

  it('shows the full title in a tooltip, also when the entry cannot be opened', async () => {
    const longTitle = 'Chiamata cliente per la revisione completa del preventivo trimestrale'
    const Wrapper = wrapper()
    render(
      <OneDayTable
        canViewCost={false}
        canWrite={false}
        entries={[entry({ title: longTitle, permissions: { view: false, update: false, delete: false } })]}
        onEditEntry={vi.fn()}
      />,
      { wrapper: Wrapper },
    )

    fireEvent.focus(screen.getByRole('button', { name: longTitle }).parentElement!)

    expect(await screen.findByRole('tooltip')).toHaveTextContent(longTitle)
  })

  it('shows the schedule as the tooltip of the duration, only when the entry has one', async () => {
    const Wrapper = wrapper()
    render(
      <OneDayTable
        canViewCost={false}
        canWrite
        entries={[
          entry({ id: 1, title: 'Con orario', start_time: '09:00', end_time: '10:30', minutes: 90 }),
          entry({ id: 2, title: 'Senza orario', start_time: null, end_time: null, minutes: 45 }),
        ]}
        onEditEntry={vi.fn()}
      />,
      { wrapper: Wrapper },
    )

    expect(screen.queryByRole('columnheader', { name: 'Schedule' })).not.toBeInTheDocument()
    expect(screen.queryByRole('columnheader', { name: 'Task' })).not.toBeInTheDocument()

    fireEvent.focus(screen.getByText('45m'))
    expect(screen.queryByRole('tooltip')).not.toBeInTheDocument()

    fireEvent.focus(screen.getByText('1h 30m'))
    expect(await screen.findByRole('tooltip')).toHaveTextContent('Schedule: 09:00 - 10:30')
  })
})

describe('TimeEntriesPeriodTable expandable notes (spec 0460 AC-012)', () => {
  const NOTE = 'Verifica del preventivo con il cliente'

  it('shows the note command only for entries that have a note', () => {
    const Wrapper = wrapper()
    render(
      <OneDayTable
        canViewCost={false}
        canWrite
        entries={[entry({ id: 1, title: 'Con nota', notes: NOTE }), entry({ id: 2, title: 'Senza nota' }), entry({ id: 3, title: 'Nota vuota', notes: '   ' })]}
        onEditEntry={vi.fn()}
      />,
      { wrapper: Wrapper },
    )

    expect(screen.getAllByRole('button', { name: 'Show the note' })).toHaveLength(1)
  })

  it('opens the note in its own full-width row and closes it again', () => {
    const Wrapper = wrapper()
    render(<OneDayTable canViewCost={false} canWrite entries={[entry({ notes: NOTE })]} onEditEntry={vi.fn()} />, {
      wrapper: Wrapper,
    })
    const toggle = screen.getByRole('button', { name: 'Show the note' })
    expect(toggle).toHaveAttribute('aria-expanded', 'false')
    // Collapsed: the note only trails the title, there is no extra row.
    // REQUIREMENT CHANGED (user request 2026-12-14): column header, day header and voce make three rows.
    expect(screen.getAllByRole('row')).toHaveLength(3)

    fireEvent.click(toggle)

    expect(screen.getAllByRole('row')).toHaveLength(4)
    expect(screen.getByRole('button', { name: 'Hide the note' })).toHaveAttribute('aria-expanded', 'true')
    expect(screen.getAllByText(NOTE).length).toBeGreaterThan(1)

    fireEvent.click(screen.getByRole('button', { name: 'Hide the note' }))

    expect(screen.getAllByRole('row')).toHaveLength(3)
    expect(screen.getByRole('button', { name: 'Show the note' })).toHaveAttribute('aria-expanded', 'false')
  })
})

describe('TimeEntriesPeriodTable cost column (spec 0460 AC-013)', () => {
  it('hides the Cost column without canViewCost', () => {
    const Wrapper = wrapper()
    render(<OneDayTable canViewCost={false} canWrite entries={[entry({ cost_cents: 3000 })]} onEditEntry={vi.fn()} />, {
      wrapper: Wrapper,
    })

    expect(screen.queryByRole('columnheader', { name: 'Cost' })).not.toBeInTheDocument()
    expect(screen.queryByText(/30,00/)).not.toBeInTheDocument()
  })

  it('shows the Cost column with the formatted amount when canViewCost is true', () => {
    const Wrapper = wrapper()
    render(<OneDayTable canViewCost canWrite entries={[entry({ cost_cents: 3000 })]} onEditEntry={vi.fn()} />, {
      wrapper: Wrapper,
    })

    expect(screen.getByRole('columnheader', { name: 'Cost' })).toBeInTheDocument()
    expect(screen.getByText(/^30,00\s*€$/)).toBeInTheDocument()
  })

  it('shows a dash for an entry without hourly cost', () => {
    const Wrapper = wrapper()
    render(<OneDayTable canViewCost canWrite entries={[entry({ cost_cents: null })]} onEditEntry={vi.fn()} />, {
      wrapper: Wrapper,
    })

    expect(screen.queryByText(/€/)).not.toBeInTheDocument()
  })
})

describe('TimeEntriesPeriodTable days grouped in one table (user request 2026-12-14)', () => {
  const days = [
    daySummary({ date: '2026-09-14', entries: [entry({ id: 1, title: 'Voce del lunedi' })] }),
    daySummary({ date: '2026-09-15', entries: [entry({ id: 2, title: 'Voce del martedi' })] }),
  ]

  it('shows the column header once and every day header followed by its voci', () => {
    const Wrapper = wrapper()
    render(<PeriodTable canViewCost={false} canWrite days={days} onCreateForDate={vi.fn()} onEditEntry={vi.fn()} />, {
      wrapper: Wrapper,
    })

    expect(screen.getAllByRole('columnheader', { name: 'Title' })).toHaveLength(1)
    const bodyRows = screen.getAllByRole('row').slice(1)
    const rowKinds = bodyRows.map((row) =>
      within(row).queryByRole('button', { name: "Hide the day's time entries" }) ? 'day' : row.textContent?.match(/Voce del \w+/)?.[0],
    )
    expect(rowKinds).toEqual(['day', 'Voce del lunedi', 'day', 'Voce del martedi'])
  })

  it("hides and shows again only the collapsed day's voci", () => {
    const Wrapper = wrapper()
    render(<PeriodTable canViewCost={false} canWrite days={days} onCreateForDate={vi.fn()} onEditEntry={vi.fn()} />, {
      wrapper: Wrapper,
    })

    const [mondayToggle] = screen.getAllByRole('button', { name: "Hide the day's time entries" })
    fireEvent.click(mondayToggle)

    expect(screen.queryByText('Voce del lunedi')).not.toBeInTheDocument()
    expect(screen.getByText('Voce del martedi')).toBeInTheDocument()
    expect(screen.getByRole('button', { name: "Show the day's time entries" })).toHaveAttribute('aria-expanded', 'false')

    fireEvent.click(screen.getByRole('button', { name: "Show the day's time entries" }))

    expect(screen.getByText('Voce del lunedi')).toBeInTheDocument()
  })

  it("opens a new time entry on the header's own date", () => {
    const onCreateForDate = vi.fn()
    const Wrapper = wrapper()
    render(
      <PeriodTable canViewCost={false} canWrite days={days} onCreateForDate={onCreateForDate} onEditEntry={vi.fn()} />,
      { wrapper: Wrapper },
    )

    fireEvent.click(screen.getAllByRole('button', { name: 'New time entry' })[1])

    expect(onCreateForDate).toHaveBeenCalledWith('2026-09-15')
  })

  it('hides the "+" and the empty day note button without canWrite', () => {
    const Wrapper = wrapper()
    render(
      <PeriodTable canViewCost={false} canWrite={false} days={days} onCreateForDate={vi.fn()} onEditEntry={vi.fn()} />,
      { wrapper: Wrapper },
    )

    expect(screen.queryByRole('button', { name: 'New time entry' })).not.toBeInTheDocument()
    expect(screen.queryByRole('button', { name: 'Add a note for this day' })).not.toBeInTheDocument()
  })
})
