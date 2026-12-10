import { beforeAll, describe, expect, it, vi } from 'vitest'
import { fireEvent, render, screen, waitFor } from '@testing-library/react'
import i18n from '@/i18n'
import { aiAssistantAdvanced as en } from '@/i18n/locales/en-ai-assistant-advanced'
import { OperatingParametersForm } from '@/features/ai-assistant-advanced/operating-parameters-form'
import type { OperatingParameter } from '@/features/ai-assistant-advanced/contracts'

const parameters: OperatingParameter[] = [
  { name: 'agent.max_model_calls', type: 'int', default: 8, min: 1, max: 50, unit: 'calls', group: 'turn', value: 8 },
  { name: 'agent.max_turn_seconds', type: 'int', default: 600, min: 30, max: 1500, unit: 'seconds', group: 'turn', value: 600 },
  { name: 'max_files', type: 'int', default: 4, min: 0, max: 20, unit: 'files', group: 'attachments', value: 4 },
]

describe('OperatingParametersForm', () => {
  beforeAll(async () => {
    i18n.addResourceBundle('en', 'aiAssistantAdvanced', en, true, true)
    await i18n.changeLanguage('en')
  })

  it('draws one section per group with a labelled field, its range and its default, from the definitions alone', () => {
    render(<OperatingParametersForm parameters={parameters} saving={false} onSave={vi.fn()} />)

    expect(screen.getByRole('heading', { name: 'Turn' })).toBeInTheDocument()
    expect(screen.getByRole('heading', { name: 'Attachments' })).toBeInTheDocument()
    expect(screen.getByLabelText('Model calls per turn')).toHaveValue(8)
    expect(screen.getByText('Between 1 and 50 calls')).toBeInTheDocument()
    expect(screen.getByText('Between 0 and 20 files')).toBeInTheDocument()
    expect(screen.getAllByText('Default: 600')).toHaveLength(1)
  })

  it('sends only what changed', async () => {
    const onSave = vi.fn()
    render(<OperatingParametersForm parameters={parameters} saving={false} onSave={onSave} />)

    fireEvent.change(screen.getByLabelText('Model calls per turn'), { target: { value: '5' } })
    fireEvent.click(screen.getByRole('button', { name: 'Save' }))

    await waitFor(() => expect(onSave).toHaveBeenCalledWith({ 'agent.max_model_calls': 5 }))
  })

  it('does not send and tells the range when a value does not fit, wired as an accessible error', async () => {
    const onSave = vi.fn()
    render(<OperatingParametersForm parameters={parameters} saving={false} onSave={onSave} />)

    fireEvent.change(screen.getByLabelText('Model calls per turn'), { target: { value: '99' } })
    fireEvent.click(screen.getByRole('button', { name: 'Save' }))

    const message = await screen.findByText('Enter a number between 1 and 50.')
    expect(onSave).not.toHaveBeenCalled()
    expect(message).toHaveAttribute('role', 'alert')
    const field = screen.getByLabelText('Model calls per turn')
    expect(field).toHaveAttribute('aria-invalid', 'true')
    expect(field.getAttribute('aria-describedby')).toContain(message.id)
  })

  it('shows the error the server gave for a field, and disables Save while saving', () => {
    const { rerender } = render(
      <OperatingParametersForm parameters={parameters} saving={false} onSave={vi.fn()} serverErrors={{ 'agent.max_turn_seconds': 'Too long for the queue.' }} />,
    )
    expect(screen.getByText('Too long for the queue.')).toBeInTheDocument()

    rerender(<OperatingParametersForm parameters={parameters} saving onSave={vi.fn()} />)
    expect(screen.getByRole('button', { name: 'Saving...' })).toBeDisabled()
  })

  it('locks the fields while saving, so an edit made meanwhile is not lost', () => {
    render(<OperatingParametersForm parameters={parameters} saving onSave={vi.fn()} />)

    expect(screen.getByLabelText('Model calls per turn')).toBeDisabled()
  })
})
