import { beforeAll, beforeEach, describe, expect, it, vi } from 'vitest'
import type { ComponentType, ReactNode } from 'react'
import { fireEvent, render, screen, waitFor, within } from '@testing-library/react'
import { QueryClient, QueryClientProvider } from '@tanstack/react-query'
import type { ColDef, ICellRendererParams } from 'ag-grid-community'
import i18n from '@/i18n'
import { TooltipProvider } from '@/components/ui/tooltip'
import { TimeEntryDayEntriesTable } from '@/features/time-entries/days/time-entry-day-entries-table'
import { dayEntryRowId, type DayEntryRow } from '@/features/time-entries/days/time-entry-note-rows'
import { buildTimeEntryColumns } from '@/features/time-entries/days/time-entry-entries-columns'
import type { TimeEntry } from '@/features/time-entries/types'

// Enterprise bootstrap is a module-load side effect irrelevant to this suite.
vi.mock('@/components/data-table/ag-grid-setup', () => ({ setupAgGrid: () => {} }))

vi.mock('@/features/appearance/ui-scale-context', () => ({ useUiScale: () => ({ factor: 1 }) }))

vi.mock('@/features/time-entries/api', () => ({
  updateTimeEntry: vi.fn(),
  deleteTimeEntry: vi.fn(),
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
// `cellRenderer` of every colDef (and the full-width note renderer; REQUIREMENT CHANGED, spec 0460: rows are `DayEntryRow`) (same convention as
// `opportunity-quotes-detail-renderer.test.tsx`) — so AC-036's gating is
// asserted against the actual title/actions cell renderers, not a stub.
vi.mock('ag-grid-react', () => ({
  AgGridReact: ({
    columnDefs,
    rowData,
    fullWidthCellRenderer: NoteRow,
  }: {
    columnDefs: ColDef<DayEntryRow>[]
    rowData: DayEntryRow[]
    fullWidthCellRenderer: ComponentType<ICellRendererParams<DayEntryRow>>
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
          <tr key={dayEntryRowId(row)}>
            {row.kind === 'note' ? (
              <td colSpan={columnDefs.length}>
                <NoteRow {...({ data: row } as ICellRendererParams<DayEntryRow>)} />
              </td>
            ) : (
              columnDefs.map((def) => (
                <td key={def.colId}>
                  {def.cellRenderer
                    ? (def.cellRenderer as (params: ICellRendererParams<DayEntryRow>) => ReactNode)({
                        data: row,
                      } as ICellRendererParams<DayEntryRow>)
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
    work_order_stage: null,
    created_at: '',
    updated_at: '',
    permissions: { update: true, delete: true },
    ...overrides,
  }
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

describe('TimeEntryDayEntriesTable row gating (AC-036)', () => {
  it('hides the row actions menu and disables the type-change button when canWrite is false', () => {
    const Wrapper = wrapper()
    render(<TimeEntryDayEntriesTable canViewCost={false} canWrite={false} entries={[entry()]} onEditEntry={vi.fn()} />, {
      wrapper: Wrapper,
    })

    expect(screen.queryByRole('button', { name: 'Actions' })).not.toBeInTheDocument()
    expect(screen.getByRole('button', { name: 'Change type' })).toBeDisabled()
    // The title itself is not openable either (`canOpenEntry` mirrors `canWrite`).
    expect(screen.getByRole('button', { name: 'Chiamata cliente' })).toBeDisabled()
  })

  it("hides the row actions menu when the entry's own permissions deny update/delete, even with canWrite true", () => {
    const Wrapper = wrapper()
    render(
      <TimeEntryDayEntriesTable
        canViewCost={false}
        canWrite
        entries={[entry({ permissions: { update: false, delete: false } })]}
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
    render(<TimeEntryDayEntriesTable canViewCost={false} canWrite entries={[entry()]} onEditEntry={onEditEntry} />, {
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
    render(<TimeEntryDayEntriesTable canViewCost={false} canWrite entries={[entry()]} onEditEntry={vi.fn()} />, {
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

describe('TimeEntryDayEntriesTable columns and title (user request 2026-11-19)', () => {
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
      schedule: true,
      task: true,
      workOrder: true,
      opportunity: true,
      registry: true,
    })
    const movable = columns.filter((column) => column.suppressMovable !== true).map((column) => column.colId)
    expect(movable).toEqual(['title', 'category', 'duration', 'schedule', 'task', 'workOrder', 'opportunity', 'registry'])
    expect(columns[0]).toMatchObject({ colId: 'actions', lockPosition: 'left', pinned: 'left' })
    // `flex`/`width` would be re-pushed on a columnDefs rebuild and undo a drag.
    expect(columns.some((column) => column.flex !== undefined)).toBe(false)
  })

  it('shows the full title in a tooltip, also when the entry cannot be opened', async () => {
    const longTitle = 'Chiamata cliente per la revisione completa del preventivo trimestrale'
    const Wrapper = wrapper()
    render(
      <TimeEntryDayEntriesTable canViewCost={false} canWrite={false} entries={[entry({ title: longTitle })]} onEditEntry={vi.fn()} />,
      { wrapper: Wrapper },
    )

    fireEvent.focus(screen.getByRole('button', { name: longTitle }).parentElement!)

    expect(await screen.findByRole('tooltip')).toHaveTextContent(longTitle)
  })
})

describe('TimeEntryDayEntriesTable expandable notes (spec 0460 AC-012)', () => {
  const NOTE = 'Verifica del preventivo con il cliente'

  it('shows the note command only for entries that have a note', () => {
    const Wrapper = wrapper()
    render(
      <TimeEntryDayEntriesTable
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
    render(<TimeEntryDayEntriesTable canViewCost={false} canWrite entries={[entry({ notes: NOTE })]} onEditEntry={vi.fn()} />, {
      wrapper: Wrapper,
    })
    const toggle = screen.getByRole('button', { name: 'Show the note' })
    expect(toggle).toHaveAttribute('aria-expanded', 'false')
    // Collapsed: the note only trails the title, there is no extra row.
    expect(screen.getAllByRole('row')).toHaveLength(2)

    fireEvent.click(toggle)

    expect(screen.getAllByRole('row')).toHaveLength(3)
    expect(screen.getByRole('button', { name: 'Hide the note' })).toHaveAttribute('aria-expanded', 'true')
    expect(screen.getAllByText(NOTE).length).toBeGreaterThan(1)

    fireEvent.click(screen.getByRole('button', { name: 'Hide the note' }))

    expect(screen.getAllByRole('row')).toHaveLength(2)
    expect(screen.getByRole('button', { name: 'Show the note' })).toHaveAttribute('aria-expanded', 'false')
  })
})

describe('TimeEntryDayEntriesTable cost column (spec 0460 AC-013)', () => {
  it('hides the Cost column without canViewCost', () => {
    const Wrapper = wrapper()
    render(<TimeEntryDayEntriesTable canViewCost={false} canWrite entries={[entry({ cost_cents: 3000 })]} onEditEntry={vi.fn()} />, {
      wrapper: Wrapper,
    })

    expect(screen.queryByRole('columnheader', { name: 'Cost' })).not.toBeInTheDocument()
    expect(screen.queryByText(/30,00/)).not.toBeInTheDocument()
  })

  it('shows the Cost column with the formatted amount when canViewCost is true', () => {
    const Wrapper = wrapper()
    render(<TimeEntryDayEntriesTable canViewCost canWrite entries={[entry({ cost_cents: 3000 })]} onEditEntry={vi.fn()} />, {
      wrapper: Wrapper,
    })

    expect(screen.getByRole('columnheader', { name: 'Cost' })).toBeInTheDocument()
    expect(screen.getByText(/^30,00\s*€$/)).toBeInTheDocument()
  })

  it('shows a dash for an entry without hourly cost', () => {
    const Wrapper = wrapper()
    render(<TimeEntryDayEntriesTable canViewCost canWrite entries={[entry({ cost_cents: null })]} onEditEntry={vi.fn()} />, {
      wrapper: Wrapper,
    })

    expect(screen.queryByText(/€/)).not.toBeInTheDocument()
  })
})
