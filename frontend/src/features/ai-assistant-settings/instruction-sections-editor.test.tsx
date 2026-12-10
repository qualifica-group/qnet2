import { describe, expect, it, vi } from 'vitest'
import { fireEvent, render, screen, waitFor, within } from '@testing-library/react'
import i18n from '@/i18n'
import { aiAssistantInstructions as itText } from '@/i18n/locales/it-ai-assistant-instructions'
import { aiAssistantInstructions as enText } from '@/i18n/locales/en-ai-assistant-instructions'
import { InstructionSectionsEditor } from '@/features/ai-assistant-settings/instruction-sections-editor'

/** Ticket 09: the editor by section. The namespace is registered here until the translations are wired (phase B). */
i18n.addResourceBundle('it', 'aiAssistantInstructions', itText, true, true)
i18n.addResourceBundle('en', 'aiAssistantInstructions', enText, true, true)

const sections = { role: 'Ruolo uno', constraints: 'Vincoli due' }

describe('InstructionSectionsEditor', () => {
  it('has the same keys in Italian and English', () => {
    expect(Object.keys(itText).sort()).toEqual(Object.keys(enText).sort())
    expect(Object.keys(itText.sections)).toEqual(Object.keys(enText.sections))
  })

  it('shows the seven sections and saves only the changed one', async () => {
    const onSave = vi.fn().mockResolvedValue(undefined)
    render(<InstructionSectionsEditor sections={sections} maxChars={50} onSave={onSave} />)

    expect(screen.getAllByRole('textbox')).toHaveLength(7)
    expect(screen.getByRole('button', { name: i18n.t('aiAssistantInstructions:save') })).toBeDisabled()

    fireEvent.change(screen.getByLabelText(itText.sections.role), { target: { value: 'Nuovo ruolo' } })
    await waitFor(() => expect(screen.getByRole('button', { name: itText.save })).toBeEnabled())
    fireEvent.click(screen.getByRole('button', { name: itText.save }))

    await waitFor(() => expect(onSave).toHaveBeenCalledWith({ instruction_sections: { role: 'Nuovo ruolo' } }))
  })

  it('blocks the save when a section is over the limit and says so, as an accessible error', async () => {
    render(<InstructionSectionsEditor sections={sections} maxChars={11} onSave={vi.fn()} />)

    fireEvent.change(screen.getByLabelText(itText.sections.format), { target: { value: 'x'.repeat(12) } })

    const message = await screen.findByText('La sezione può avere al massimo 11 caratteri.')
    expect(message).toHaveAttribute('role', 'alert')
    const field = screen.getByLabelText(itText.sections.format)
    expect(field).toHaveAttribute('aria-invalid', 'true')
    expect(field.getAttribute('aria-describedby')).toContain(message.id)
    expect(screen.getByRole('button', { name: itText.save })).toBeDisabled()
  })

  it('restores one section, and all of them only after the confirmation', async () => {
    const onSave = vi.fn().mockResolvedValue(undefined)
    render(<InstructionSectionsEditor sections={sections} maxChars={50} onSave={onSave} />)

    fireEvent.click(screen.getAllByRole('button', { name: itText.restoreSection })[2])
    await waitFor(() => expect(onSave).toHaveBeenCalledWith({ reset_instruction_sections: ['context'] }))

    fireEvent.click(screen.getByRole('button', { name: itText.restoreAll }))
    expect(onSave).toHaveBeenCalledTimes(1)
    fireEvent.click(within(await screen.findByRole('alertdialog')).getByRole('button', { name: itText.confirm }))
    await waitFor(() => expect(onSave).toHaveBeenLastCalledWith({
      reset_instruction_sections: ['role', 'constraints', 'context', 'format', 'examples', 'avoid', 'success_criteria'],
    }))
  })
})
