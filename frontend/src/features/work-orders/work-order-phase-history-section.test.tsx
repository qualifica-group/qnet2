import { beforeAll, beforeEach, describe, expect, it, vi } from 'vitest'
import { screen, waitFor, within } from '@testing-library/react'
import i18n from '@/i18n'
import { fetchWorkOrderPhaseChanges } from '@/features/work-orders/phase-changes-api'
import { WorkOrderPhaseHistorySection } from '@/features/work-orders/work-order-phase-history-section'
import { renderDetail } from '@/features/work-orders/work-order-detail-test-utils'
import type { WorkOrderPhaseChange } from '@/features/work-orders/types'

/** Spec 0459 D-4: "Storico stati" of the Info tab. */

vi.mock('@/features/work-orders/phase-changes-api', async (importOriginal) => ({
  ...(await importOriginal<typeof import('@/features/work-orders/phase-changes-api')>()),
  fetchWorkOrderPhaseChanges: vi.fn(),
}))

const change = (overrides: Partial<WorkOrderPhaseChange>): WorkOrderPhaseChange => ({
  id: 1,
  work_order_id: 4,
  from_phase: null,
  to_phase: 'to_plan',
  changed_at: '2026-11-10T09:30:00Z',
  changed_by: null,
  origin: 'app',
  ...overrides,
})

beforeAll(async () => {
  await i18n.changeLanguage('en')
})

beforeEach(() => {
  vi.mocked(fetchWorkOrderPhaseChanges).mockReset()
})

describe('WorkOrderPhaseHistorySection', () => {
  it('lists the birth, a change with its user and a recovered origin', async () => {
    vi.mocked(fetchWorkOrderPhaseChanges).mockResolvedValue([
      change({
        id: 3,
        from_phase: 'to_plan',
        to_phase: 'in_progress',
        changed_by: { id: 21, name: 'Ada Alberti' },
        origin: 'recovered',
      }),
      change({ id: 2, to_phase: 'to_plan', origin: 'legacy_date', changed_at: '2026-10-01T00:00:00Z' }),
    ])

    renderDetail(<WorkOrderPhaseHistorySection workOrderId={4} currentPhase="in_progress" />)

    const items = await screen.findAllByRole('listitem')
    expect(items).toHaveLength(2)
    expect(within(items[0]).getByText('Ada Alberti')).toBeInTheDocument()
    expect(within(items[0]).getByText('Recovered from the change log')).toBeInTheDocument()
    expect(within(items[0]).getByText('To plan')).toBeInTheDocument()
    expect(within(items[0]).getByText('In progress')).toBeInTheDocument()
    expect(within(items[1]).getByText('Created')).toBeInTheDocument()
    expect(within(items[1]).getByText('01/10/2026')).toBeInTheDocument()
    expect(within(items[1]).getByText('Previous QNet date')).toBeInTheDocument()
    expect(screen.queryByText('Recorded by QNet')).not.toBeInTheDocument()
  })

  it('shows the empty message when no change is recorded', async () => {
    vi.mocked(fetchWorkOrderPhaseChanges).mockResolvedValue([])

    renderDetail(<WorkOrderPhaseHistorySection workOrderId={4} currentPhase="to_plan" />)

    expect(await screen.findByText('No status change recorded')).toBeInTheDocument()
  })

  it('shows an alert when the history cannot be loaded', async () => {
    vi.mocked(fetchWorkOrderPhaseChanges).mockRejectedValue(new Error('boom'))

    renderDetail(<WorkOrderPhaseHistorySection workOrderId={4} currentPhase="to_plan" />)

    await waitFor(() => expect(screen.getByRole('alert')).toHaveTextContent('Could not load the status history'))
  })
})
