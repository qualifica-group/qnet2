import { beforeAll, beforeEach, describe, expect, it, vi } from 'vitest'
import { fireEvent, screen, waitFor } from '@testing-library/react'
import axios from 'axios'
import i18n from '@/i18n'
import { fetchWorkOrderFormContext, updateWorkOrder } from '@/features/work-orders/api'
import { WorkOrderDetailView } from '@/features/work-orders/work-order-detail'
import { detailWorkOrder, renderDetail } from '@/features/work-orders/work-order-detail-test-utils'
import type { FieldPermission } from '@/features/authorization/types'

/**
 * The title "tab" at the end of the detail's strip edits the title in place
 * (user directive 2026-12-03, like the legacy "Gestione commessa"): a pencil
 * on hover opens its input, Enter saves a PATCH of the title alone, Esc
 * cancels without a request, a blank title goes back to the automatic one.
 */

vi.mock('@/features/modules/use-module-open-mode', () => ({
  useModuleOpenMode: () => 'modal',
}))

vi.mock('@/features/auth/use-abilities', () => ({
  useAbilities: () => ({ can: () => false, hasRole: () => false, roles: [], isLoading: false }),
}))

vi.mock('sonner', () => ({ toast: { success: vi.fn(), error: vi.fn() } }))

vi.mock('@/features/work-orders/task-board/work-order-task-board', () => ({
  WorkOrderTaskBoard: () => <div>task-board</div>,
}))

vi.mock('@/features/work-orders/api', async () => {
  const actual = await vi.importActual<typeof import('@/features/work-orders/api')>('@/features/work-orders/api')
  return { ...actual, updateWorkOrder: vi.fn(), fetchWorkOrderFormContext: vi.fn() }
})

const READ_ONLY_FIELD: FieldPermission = {
  visible: true,
  hidden: false,
  editable: false,
  readonly: true,
  required: false,
  disabled: false,
}

const label = (key: string, options?: Record<string, unknown>) => i18n.t(key, options)
const titleLabel = () => label('workOrders.form.title')
const queryPencil = () => screen.queryByRole('button', { name: label('common.inlineEdit.edit', { field: titleLabel() }) })
const titleInput = () => screen.getByRole('textbox', { name: titleLabel() })

function renderTitleTab(record = detailWorkOrder()) {
  const onChanged = vi.fn()
  renderDetail(<WorkOrderDetailView workOrder={record} onChanged={onChanged} />)
  return { onChanged }
}

beforeAll(async () => {
  await i18n.changeLanguage('en')
})

beforeEach(() => {
  vi.mocked(updateWorkOrder).mockReset()
  vi.mocked(fetchWorkOrderFormContext).mockReset()
  vi.mocked(fetchWorkOrderFormContext).mockResolvedValue({ applicable_attributes: [], attribute_layout: null, locked_attributes: [] })
})

describe('WorkOrderTitleTab — in-place title edit', () => {
  it('opens the title input from the pencil, prefilled with the current title', () => {
    renderTitleTab()

    fireEvent.click(queryPencil()!)

    expect(titleInput()).toHaveValue('Installazione impianto')
    expect(titleInput()).toHaveFocus()
  })

  it('saves the title alone on Enter and reports the change', async () => {
    const record = detailWorkOrder()
    vi.mocked(updateWorkOrder).mockResolvedValueOnce({ ...record, title: 'Nuovo titolo' })
    const { onChanged } = renderTitleTab(record)

    fireEvent.click(queryPencil()!)
    fireEvent.change(titleInput(), { target: { value: 'Nuovo titolo' } })
    fireEvent.keyDown(titleInput(), { key: 'Enter' })

    await waitFor(() => expect(updateWorkOrder).toHaveBeenCalledWith(4, { title: 'Nuovo titolo' }))
    await waitFor(() => expect(onChanged).toHaveBeenCalledOnce())
    expect(screen.queryByRole('textbox', { name: titleLabel() })).not.toBeInTheDocument()
  })

  it('sends a cleared title as null, so the server derives the automatic one', async () => {
    const record = detailWorkOrder()
    vi.mocked(updateWorkOrder).mockResolvedValueOnce({ ...record, title: 'COM-0001 - Consulenza', title_is_manual: false })
    renderTitleTab(record)

    fireEvent.click(queryPencil()!)
    fireEvent.change(titleInput(), { target: { value: '' } })
    fireEvent.click(screen.getByRole('button', { name: label('common.inlineEdit.save') }))

    await waitFor(() => expect(updateWorkOrder).toHaveBeenCalledWith(4, { title: null }))
  })

  it('restores the title on Esc, without any request', () => {
    renderTitleTab()

    fireEvent.click(queryPencil()!)
    fireEvent.change(titleInput(), { target: { value: 'Da scartare' } })
    fireEvent.keyDown(titleInput(), { key: 'Escape' })

    expect(updateWorkOrder).not.toHaveBeenCalled()
    expect(screen.queryByRole('textbox', { name: titleLabel() })).not.toBeInTheDocument()
    expect(screen.getByRole('button', { name: 'Installazione impianto' })).toBeInTheDocument()
  })

  it('keeps the input open with the server message on a refused save', async () => {
    vi.mocked(updateWorkOrder).mockRejectedValueOnce(
      new axios.AxiosError('422', '422', undefined, undefined, {
        status: 422,
        data: { errors: { title: ['Titolo non valido.'] } },
      } as never),
    )
    renderTitleTab()

    fireEvent.click(queryPencil()!)
    fireEvent.change(titleInput(), { target: { value: 'X' } })
    fireEvent.keyDown(titleInput(), { key: 'Enter' })

    expect(await screen.findByRole('alert')).toHaveTextContent('Titolo non valido.')
    expect(titleInput()).toHaveAttribute('aria-invalid', 'true')
  })

  it('offers no pencil when the title is read-only for the actor', () => {
    const record = detailWorkOrder()
    renderTitleTab({ ...record, permissions: { ...record.permissions, fields: { title: READ_ONLY_FIELD } } })

    expect(screen.getByRole('button', { name: 'Installazione impianto' })).toBeInTheDocument()
    expect(queryPencil()).not.toBeInTheDocument()
  })
})
