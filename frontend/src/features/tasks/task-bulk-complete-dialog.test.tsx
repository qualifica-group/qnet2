import { beforeAll, beforeEach, describe, expect, it, vi } from 'vitest'
import { fireEvent, render, screen, waitFor } from '@testing-library/react'
import { QueryClient, QueryClientProvider } from '@tanstack/react-query'
import { AxiosError, AxiosHeaders } from 'axios'
import { toast } from 'sonner'
import i18n from '@/i18n'
import { TaskBulkCompleteDialog } from '@/features/tasks/task-bulk-complete-dialog'
import { bulkTaskAction } from '@/features/tasks/api'
import type { TableRow } from '@/features/table/types'

/** Spec 0156 D-6: bulk "Completa" — closure_feedback + mandatory segnatempo, and the 422 incompatible_tasks split. */

vi.mock('sonner', () => ({ toast: { success: vi.fn(), error: vi.fn() } }))

vi.mock('@/features/tasks/api', async () => {
  const actual = await vi.importActual<typeof import('@/features/tasks/api')>('@/features/tasks/api')
  return { ...actual, bulkTaskAction: vi.fn() }
})

vi.mock('@/features/time-entries/form/time-entry-type-picker', () => ({
  useTimeEntryTypeOptions: () => ({
    options: [{ id: 2, label: 'Attività', meta: { color: 'blue', icon: 'clipboard-list' } }],
    isPending: false,
    isError: false,
    refetch: vi.fn(),
  }),
  TimeEntryTypePicker: ({ value }: { value: number | null }) => <div>{value ?? ''}</div>,
}))

function fieldValidationError(status: number, data: unknown): AxiosError {
  const error = new AxiosError('failed')
  error.response = { status, statusText: 'error', data, headers: {}, config: { headers: new AxiosHeaders() } }
  return error
}

/** A minimal `TaskRow`, `requires_time_entry` set the way the row's own grid projection sends it. */
function taskRow(id: number, requiresTimeEntry: boolean): TableRow {
  return { id, actions: [], requires_time_entry: requiresTimeEntry }
}

function renderDialog(taskIds = [5], rows: TableRow[] = [taskRow(5, true)]) {
  const onClose = vi.fn()
  const onSuccess = vi.fn()
  const client = new QueryClient({ defaultOptions: { queries: { retry: false } } })
  render(
    <QueryClientProvider client={client}>
      <TaskBulkCompleteDialog taskIds={taskIds} rows={rows} onClose={onClose} onSuccess={onSuccess} />
    </QueryClientProvider>,
  )
  return { onClose, onSuccess }
}

const label = (key: string, options?: Record<string, unknown>) => i18n.t(key, options)

// REQUIREMENT CHANGED (spec 0460): the segnatempo note is mandatory (>= 10 characters).
function fillNote() {
  fireEvent.change(screen.getByLabelText(new RegExp(`^${label('timeEntries.form.notes')}`)), {
    target: { value: 'Lavoro svolto per il cliente' },
  })
}

beforeAll(async () => {
  await i18n.changeLanguage('en')
})

beforeEach(() => {
  vi.mocked(bulkTaskAction).mockReset()
  vi.mocked(toast.success).mockReset()
  vi.mocked(toast.error).mockReset()
})

describe('TaskBulkCompleteDialog', () => {
  it('blocks the submit when the segnatempo minutes are empty', async () => {
    renderDialog()

    fireEvent.click(screen.getByRole('button', { name: label('tasks.bulk.completeDialog.confirm') }))

    expect(await screen.findByText(label('timeEntries.form.minutesRequired'))).toBeInTheDocument()
    expect(bulkTaskAction).not.toHaveBeenCalled()
  })

  it('submits closure_feedback and time_entry together, toasts success and closes (AC-007)', async () => {
    vi.mocked(bulkTaskAction).mockResolvedValueOnce({ affected: 1 })
    const { onClose, onSuccess } = renderDialog([5])

    fireEvent.change(screen.getByLabelText(label('tasks.actions.completeDialog.feedback')), {
      target: { value: 'Consegnato' },
    })
    fireEvent.change(screen.getByLabelText(new RegExp(`^${label('timeEntries.form.minutes')}`)), {
      target: { value: '01:00' },
    })
    fillNote()
    fireEvent.click(screen.getByRole('button', { name: label('tasks.bulk.completeDialog.confirm') }))

    await waitFor(() =>
      expect(bulkTaskAction).toHaveBeenCalledWith({
        action: 'complete',
        task_ids: [5],
        closure_feedback: 'Consegnato',
        time_entry: expect.objectContaining({ minutes: 60 }),
        // REQUIREMENT CHANGED (spec 0338): the segnatempo is a total, split by time_entry_shares.
        time_entry_shares: [{ task_id: 5, minutes: 60 }],
      }),
    )
    await waitFor(() => expect(toast.success).toHaveBeenCalledWith(label('tasks.bulk.success', { count: 1 })))
    expect(onClose).toHaveBeenCalled()
    expect(onSuccess).toHaveBeenCalledWith(1)
  })

  it('omits closure_feedback when left blank', async () => {
    vi.mocked(bulkTaskAction).mockResolvedValueOnce({ affected: 1 })
    renderDialog([5])

    fireEvent.change(screen.getByLabelText(new RegExp(`^${label('timeEntries.form.minutes')}`)), {
      target: { value: '00:30' },
    })
    fillNote()
    fireEvent.click(screen.getByRole('button', { name: label('tasks.bulk.completeDialog.confirm') }))

    await waitFor(() => expect(bulkTaskAction).toHaveBeenCalled())
    const [payload] = vi.mocked(bulkTaskAction).mock.calls[0]
    // The key may be present with an `undefined` value (RHF's own object
    // literal) — JSON dropping it at the wire boundary is what actually
    // matters, so assert on the value, not `toHaveProperty`'s key presence.
    expect(payload.closure_feedback).toBeUndefined()
  })

  it('on 422 with incompatible_tasks: shows the reasons and applies NOTHING (e.g. a task requiring validation)', async () => {
    vi.mocked(bulkTaskAction).mockRejectedValueOnce(
      fieldValidationError(422, {
        success: false,
        message: 'x',
        incompatible_tasks: [{ id: 5, reason: 'Richiede validazione.' }],
      }),
    )
    const { onClose, onSuccess } = renderDialog([5])

    fireEvent.change(screen.getByLabelText(new RegExp(`^${label('timeEntries.form.minutes')}`)), {
      target: { value: '00:15' },
    })
    fillNote()
    fireEvent.click(screen.getByRole('button', { name: label('tasks.bulk.completeDialog.confirm') }))

    await waitFor(() =>
      expect(toast.error).toHaveBeenCalledWith(
        label('tasks.bulk.incompatibleError', { count: 1 }),
        expect.objectContaining({
          description: label('tasks.bulk.incompatibleReason', { id: 5, reason: 'Richiede validazione.' }),
        }),
      ),
    )
    expect(onClose).not.toHaveBeenCalled()
    expect(onSuccess).not.toHaveBeenCalled()
  })

  /** Spec 0162 D-4: the switch renders only when NONE of the selected rows requires the segnatempo. */
  it('shows no switch when a selected task requires the segnatempo (AC-006)', () => {
    renderDialog([5, 6], [taskRow(5, false), taskRow(6, true)])

    expect(screen.queryByRole('switch')).not.toBeInTheDocument()
  })

  it('shows the "Registra il tempo" switch, ON by default, when no selected task requires it (AC-006)', () => {
    renderDialog([5, 6], [taskRow(5, false), taskRow(6, false)])

    const toggle = screen.getByRole('switch', { name: label('tasks.actions.completeDialog.trackTime') })
    expect(toggle).toHaveAttribute('aria-checked', 'true')
  })

  it('with the switch off: submits without time_entry (AC-006)', async () => {
    vi.mocked(bulkTaskAction).mockResolvedValueOnce({ affected: 2 })
    renderDialog([5, 6], [taskRow(5, false), taskRow(6, false)])

    fireEvent.click(screen.getByRole('switch', { name: label('tasks.actions.completeDialog.trackTime') }))
    expect(screen.queryByLabelText(new RegExp(`^${label('timeEntries.form.minutes')}`))).not.toBeInTheDocument()

    fireEvent.click(screen.getByRole('button', { name: label('tasks.bulk.completeDialog.confirm') }))

    await waitFor(() => expect(bulkTaskAction).toHaveBeenCalled())
    const [payload] = vi.mocked(bulkTaskAction).mock.calls[0]
    expect(payload.time_entry).toBeUndefined()
  })

  /** Spec 0338 AC-010/AC-011/AC-013. */
  describe('time split (spec 0338)', () => {
    const titledRows: TableRow[] = [
      { id: 5, actions: [], requires_time_entry: false, title: 'Alpha' },
      { id: 6, actions: [], requires_time_entry: false, title: 'Beta' },
      { id: 7, actions: [], requires_time_entry: false, title: 'Gamma' },
    ]
    const minutesField = () => screen.getByLabelText(new RegExp(`^${label('timeEntries.form.minutes')}`))
    const quota = (title: string) => screen.getByLabelText(label('tasks.bulk.shares.minutesFor', { title }))

    it('lists the tasks with an even split, recalculates on total change and tracks the assigned sum', () => {
      renderDialog([5, 6, 7], titledRows)

      expect(screen.getByText(label('tasks.bulk.completeDialog.description', { count: 3 }))).toBeInTheDocument()
      fireEvent.change(minutesField(), { target: { value: '01:40' } })
      expect(quota('Alpha')).toHaveValue(34)
      expect(quota('Beta')).toHaveValue(33)
      expect(quota('Gamma')).toHaveValue(33)

      fireEvent.change(quota('Gamma'), { target: { value: '30' } })
      expect(screen.getByText(label('tasks.bulk.shares.assigned', { assigned: 97, total: 100 }))).toBeInTheDocument()

      fireEvent.change(minutesField(), { target: { value: '03:00' } })
      expect(quota('Gamma')).toHaveValue(60)
    })

    it('blocks the submit with a message when the quotas do not add up', async () => {
      renderDialog([5, 6, 7], titledRows)

      fireEvent.change(minutesField(), { target: { value: '01:40' } })
      fireEvent.change(quota('Gamma'), { target: { value: '30' } })

      expect(screen.getByRole('alert')).toHaveTextContent(label('tasks.bulk.shares.mismatch', { total: 100 }))
      fireEvent.click(screen.getByRole('button', { name: label('tasks.bulk.completeDialog.confirm') }))
      await new Promise((resolve) => setTimeout(resolve, 50))
      expect(bulkTaskAction).not.toHaveBeenCalled()
    })

    it('sends time_entry_shares in row order and shows the slots when a start time is set', async () => {
      vi.mocked(bulkTaskAction).mockResolvedValueOnce({ affected: 3 })
      renderDialog([5, 6, 7], titledRows)

      fireEvent.change(screen.getByLabelText(new RegExp(`^${label('timeEntries.form.startTime')}`)), {
        target: { value: '09:00' },
      })
      fireEvent.change(minutesField(), { target: { value: '03:00' } })
      fillNote()
      expect(screen.getByText(label('tasks.bulk.shares.slot', { start: '09:00', end: '10:00' }))).toBeInTheDocument()
      fireEvent.click(screen.getByRole('button', { name: label('tasks.bulk.completeDialog.confirm') }))

      await waitFor(() => expect(bulkTaskAction).toHaveBeenCalled())
      const [payload] = vi.mocked(bulkTaskAction).mock.calls[0]
      expect(payload.time_entry?.minutes).toBe(180)
      expect(payload.time_entry_shares).toEqual([
        { task_id: 5, minutes: 60 },
        { task_id: 6, minutes: 60 },
        { task_id: 7, minutes: 60 },
      ])
    })

    it('hides the section and sends no shares with the switch off (AC-013)', async () => {
      vi.mocked(bulkTaskAction).mockResolvedValueOnce({ affected: 3 })
      renderDialog([5, 6, 7], titledRows)

      fireEvent.click(screen.getByRole('switch', { name: label('tasks.actions.completeDialog.trackTime') }))
      expect(screen.queryByText(label('tasks.bulk.shares.title'))).not.toBeInTheDocument()
      fireEvent.click(screen.getByRole('button', { name: label('tasks.bulk.completeDialog.confirm') }))

      await waitFor(() => expect(bulkTaskAction).toHaveBeenCalled())
      const [payload] = vi.mocked(bulkTaskAction).mock.calls[0]
      expect(payload.time_entry_shares).toBeUndefined()
    })
  })
})
