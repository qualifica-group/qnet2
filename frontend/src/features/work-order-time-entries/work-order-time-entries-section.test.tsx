import { beforeAll, beforeEach, describe, expect, it, vi } from 'vitest'
import { fireEvent, render, screen, waitFor, within } from '@testing-library/react'
import { QueryClient, QueryClientProvider } from '@tanstack/react-query'
import i18n from '@/i18n'
import { WorkOrderTimeEntriesSection } from '@/features/work-order-time-entries/work-order-time-entries-section'
import type { WorkOrderTimeEntries, WorkOrderTimeEntry } from '@/features/work-order-time-entries/types'

const fetchMock = vi.fn<(id: number) => Promise<WorkOrderTimeEntries>>()
vi.mock('@/features/work-order-time-entries/api', () => ({
  fetchWorkOrderTimeEntries: (id: number) => fetchMock(id),
}))

const ENTRY: WorkOrderTimeEntry = {
  id: 11,
  date: '2026-09-15',
  user: { id: 1, name: 'Anna Rossi' },
  title: 'Sopralluogo',
  task_type: { id: 3, name: 'Tecnico', color: null, icon: null },
  task_category: null,
  task: { id: 8, title: 'Verifica impianto' },
  work_order_stage: { id: 2, name: 'Esecuzione' },
  start_time: '09:00',
  end_time: '10:30',
  minutes: 90,
  notes: 'Verificato il quadro elettrico',
}

const WITHOUT_COST: WorkOrderTimeEntries = {
  can_view_cost: false,
  totals: { people_count: 2, minutes: 135, entries_count: 2 },
  people: [
    { user: { id: 1, name: 'Anna Rossi' }, minutes: 90, entries_count: 1 },
    { user: { id: 2, name: 'Bruno Bianchi' }, minutes: 45, entries_count: 1 },
  ],
  entries: [ENTRY, { ...ENTRY, id: 12, user: { id: 2, name: 'Bruno Bianchi' }, minutes: 45, notes: null }],
}

const WITH_COST: WorkOrderTimeEntries = {
  can_view_cost: true,
  totals: { ...WITHOUT_COST.totals, cost_cents: 3000, unpriced_minutes: 45 },
  people: [
    { ...WITHOUT_COST.people[0], cost_cents: 3000, unpriced_minutes: 0 },
    { ...WITHOUT_COST.people[1], cost_cents: 0, unpriced_minutes: 45 },
  ],
  entries: [
    { ...WITHOUT_COST.entries[0], cost_cents: 3000 },
    { ...WITHOUT_COST.entries[1], cost_cents: null },
  ],
}

function renderSection() {
  const client = new QueryClient({ defaultOptions: { queries: { retry: false } } })
  return render(
    <QueryClientProvider client={client}>
      <WorkOrderTimeEntriesSection workOrderId={4} />
    </QueryClientProvider>,
  )
}

const table = (caption: string) => screen.getByRole('table', { name: caption })

describe('WorkOrderTimeEntriesSection (spec 0467)', () => {
  beforeAll(async () => {
    await i18n.changeLanguage('en')
  })

  beforeEach(() => {
    fetchMock.mockReset()
  })

  it('AC-008: shows totals, people and entries without any cost when can_view_cost is false', async () => {
    fetchMock.mockResolvedValue(WITHOUT_COST)
    renderSection()

    const people = await screen.findByRole('table', { name: 'Hours and cost per person on the work order' })
    expect(fetchMock).toHaveBeenCalledWith(4)
    expect(screen.getByText('Hours logged').nextSibling).toHaveTextContent('2h 15m')
    expect(within(people).getByText('Bruno Bianchi')).toBeInTheDocument()
    const entries = table('Time entries of the work order')
    expect(within(entries).getAllByRole('row')).toHaveLength(3)
    expect(within(entries).getByText('Verificato il quadro elettrico')).toBeInTheDocument()
    expect(screen.queryByText('Cost')).not.toBeInTheDocument()
    expect(screen.queryByRole('columnheader', { name: 'Cost' })).not.toBeInTheDocument()
  })

  it('AC-008: shows the cost per entry, per person and in total, with the hours without cost', async () => {
    fetchMock.mockResolvedValue(WITH_COST)
    renderSection()

    const people = await screen.findByRole('table', { name: 'Hours and cost per person on the work order' })
    expect(screen.getByText('45m without cost')).toBeInTheDocument()
    expect(within(people).getByRole('columnheader', { name: 'Hours without cost' })).toBeInTheDocument()
    const entries = table('Time entries of the work order')
    expect(within(entries).getByRole('columnheader', { name: 'Cost' })).toBeInTheDocument()
    expect(within(entries).getByTitle('Cost not available')).toHaveTextContent('—')
    expect(within(entries).getAllByText(/30,00/)).toHaveLength(1)
  })

  it('AC-009: shows the empty state', async () => {
    fetchMock.mockResolvedValue({ can_view_cost: false, totals: { people_count: 0, minutes: 0, entries_count: 0 }, people: [], entries: [] })
    renderSection()

    expect(await screen.findByText('No time entries on the work order.')).toBeInTheDocument()
  })

  it('AC-009: shows the loading state, then the error with a retry', async () => {
    fetchMock.mockRejectedValueOnce(new Error('boom')).mockResolvedValueOnce(WITHOUT_COST)
    renderSection()

    expect(screen.getByRole('status', { name: 'Loading time entries' })).toBeInTheDocument()
    const alert = await screen.findByRole('alert')
    expect(alert).toHaveTextContent('Could not load the time entries of the work order.')

    fireEvent.click(within(alert).getByRole('button', { name: 'Retry' }))

    await waitFor(() => expect(screen.getByRole('table', { name: 'Time entries of the work order' })).toBeInTheDocument())
  })
})
