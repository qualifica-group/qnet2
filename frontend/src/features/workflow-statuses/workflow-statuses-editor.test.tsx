import { beforeAll, describe, expect, it, vi } from 'vitest'
import { fireEvent, render, screen } from '@testing-library/react'
import i18n from '@/i18n'
import { WorkflowStatusesEditor } from '@/features/workflow-statuses/workflow-statuses-editor'
import { WorkflowStatusOption } from '@/features/workflow-statuses/workflow-status-option'
import type { WorkflowStatusFormRow, WorkflowStatusGroupOption } from '@/features/workflow-statuses/types'

/**
 * Spec 0047 amendment: a working status carries a `description` and a
 * `requires_note` marker. These pin where the two surface — the configurator
 * editor (editable) and the status picker option (read-only marker).
 */
beforeAll(async () => {
  await i18n.changeLanguage('en')
})

const GROUPS: WorkflowStatusGroupOption[] = [
  { value: 'open', label: 'Open', badgeClassName: '' },
  { value: 'pending', label: 'Pending', badgeClassName: '' },
  { value: 'validated', label: 'Validated', badgeClassName: '' },
]

const ROWS: WorkflowStatusFormRow[] = [
  {
    id: 'system-open',
    statusId: 1,
    name: 'Open',
    description: 'First take-over of the request',
    color: null,
    group: 'open',
    system_key: 'open',
    requires_note: false,
  },
  {
    id: 'custom-1',
    statusId: 2,
    name: 'Waiting',
    description: null,
    color: 'orange',
    group: 'pending',
    system_key: null,
    requires_note: true,
  },
]

function renderEditor(
  onUpdateRow = vi.fn(),
  features: { showRequiresNote?: boolean; showCreatesContract?: boolean; showProgressPercentage?: boolean } = {
    showRequiresNote: true,
  },
  rows: WorkflowStatusFormRow[] = ROWS,
) {
  render(
    <WorkflowStatusesEditor
      rows={rows}
      groups={GROUPS}
      {...features}
      onReorder={vi.fn()}
      onAddCustom={vi.fn()}
      onRemoveCustom={vi.fn()}
      onUpdateRow={onUpdateRow}
    />,
  )
  return onUpdateRow
}

describe('WorkflowStatusesEditor — group of a custom row', () => {
  // User directive 2026-08-07: "Validato" is one of the group values a custom
  // row may take from the select, never a system row of its own.
  it('offers the validated group on a custom row and patches it on pick', () => {
    const onUpdateRow = renderEditor()

    fireEvent.click(screen.getByRole('combobox', { name: 'Group' }))
    fireEvent.click(screen.getByRole('option', { name: 'Validated' }))

    expect(onUpdateRow).toHaveBeenCalledWith('custom-1', { group: 'validated' })
  })

  it('keeps a system row on a read-only group badge, with no select of its own', () => {
    renderEditor()

    // One select only: the 'open' row is a system one and its group is fixed.
    expect(screen.getAllByRole('combobox', { name: 'Group' })).toHaveLength(1)
    expect(screen.getByText('Open')).toBeInTheDocument()
  })
})

describe('WorkflowStatusesEditor — description and note marker', () => {
  it('renders the persisted description of every row, system rows included', () => {
    renderEditor()

    const descriptions = screen.getAllByLabelText('Status description')
    expect(descriptions).toHaveLength(2)
    expect(descriptions[0]).toHaveValue('First take-over of the request')
    expect(descriptions[1]).toHaveValue('')
  })

  it('patches the row with the typed description, and with null once cleared', () => {
    const onUpdateRow = renderEditor()
    const description = screen.getAllByLabelText('Status description')[1]

    fireEvent.change(description, { target: { value: 'Waiting for the documents' } })
    expect(onUpdateRow).toHaveBeenCalledWith('custom-1', { description: 'Waiting for the documents' })

    // Clearing the row that HAS a description patches it back to null.
    fireEvent.change(screen.getAllByLabelText('Status description')[0], { target: { value: '' } })
    expect(onUpdateRow).toHaveBeenCalledWith('system-open', { description: null })
  })

  it('toggles `requires_note` from the switch and marks the flagged row with the badge', () => {
    const onUpdateRow = renderEditor()

    const switches = screen.getAllByRole('switch', { name: 'Requires an explanatory note' })
    expect(switches[1]).toBeChecked()

    fireEvent.click(switches[0])
    expect(onUpdateRow).toHaveBeenCalledWith('system-open', { requires_note: true })

    // Only the flagged row carries the marker.
    expect(screen.getAllByText('Note required')).toHaveLength(1)
  })
})

describe('WorkflowStatusesEditor — optional fields', () => {
  it('hides the note switch and the progress input unless the domain opts in', () => {
    renderEditor(vi.fn(), {})

    expect(screen.queryByRole('switch')).toBeNull()
    expect(screen.queryByRole('spinbutton')).toBeNull()
  })

  it('patches the progress percentage as a clamped number, and null once cleared', () => {
    const onUpdateRow = renderEditor(
      vi.fn(),
      { showProgressPercentage: true },
      ROWS.map((row) => ({ ...row, progress_percentage: row.id === 'custom-1' ? 40 : null })),
    )
    const inputs = screen.getAllByRole('spinbutton', { name: 'Progress %' })
    expect(inputs[1]).toHaveValue(40)
    expect(inputs[0]).toHaveValue(null)

    fireEvent.change(inputs[0], { target: { value: '150' } })
    expect(onUpdateRow).toHaveBeenCalledWith('system-open', { progress_percentage: 100 })

    fireEvent.change(inputs[1], { target: { value: '' } })
    expect(onUpdateRow).toHaveBeenCalledWith('custom-1', { progress_percentage: null })
    expect(screen.queryByRole('switch')).toBeNull()
  })
})

describe('WorkflowStatusesEditor — creates the contract (spec 0457)', () => {
  const WON_ROWS: WorkflowStatusFormRow[] = [
    ...ROWS,
    { id: 'custom-2', statusId: 3, name: 'To convoke', description: null, color: null, group: 'closed_won', system_key: null, creates_contract: false },
  ]

  it('shows the switch on the positive-close row only, and patches the flag', () => {
    const onUpdateRow = renderEditor(vi.fn(), { showCreatesContract: true }, WON_ROWS)

    const toggle = screen.getByRole('switch', { name: 'Creates the contract' })
    expect(screen.getAllByRole('switch', { name: 'Creates the contract' })).toHaveLength(1)
    expect(toggle).not.toBeChecked()

    fireEvent.click(toggle)

    expect(onUpdateRow).toHaveBeenCalledWith('custom-2', { creates_contract: true })
  })

  it('hides the switch unless the domain opts in', () => {
    renderEditor(vi.fn(), {}, WON_ROWS)

    expect(screen.queryByRole('switch', { name: 'Creates the contract' })).toBeNull()
  })
})

describe('WorkflowStatusOption', () => {
  it('shows the description and the note marker of the option', () => {
    render(
      <WorkflowStatusOption
        name="Waiting"
        description="Waiting for the documents"
        color="orange"
        requiresNote
      />,
    )

    expect(screen.getByText('Waiting')).toBeInTheDocument()
    expect(screen.getByText('Waiting for the documents')).toBeInTheDocument()
    expect(screen.getByText('Note required')).toBeInTheDocument()
  })

  it('shows neither when the status has no description and requires no note', () => {
    render(<WorkflowStatusOption name="Open" description={null} color={null} requiresNote={false} />)

    expect(screen.getByText('Open')).toBeInTheDocument()
    expect(screen.queryByText('Note required')).toBeNull()
  })
})
