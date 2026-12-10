import { beforeAll, describe, expect, it, vi } from 'vitest'
import { fireEvent, render, screen, waitFor } from '@testing-library/react'
import i18n from '@/i18n'
import { EmptyScreenSection } from '@/features/ai-assistant-settings/empty-screen-section'
import {
  aiAssistantEmptyScreenEn,
  aiAssistantEmptyScreenIt,
  EMPTY_SCREEN_NAMESPACE,
} from '@/features/ai-assistant-settings/empty-screen-texts'
import type { EmptyScreenValues } from '@/features/ai-assistant-settings/empty-screen-section'

/** Ticket 10: the section edits text and three suggestions per language; the data comes in as props. */

const VALUE: EmptyScreenValues = {
  it: { text: 'Chiedimi di leggere i dati', suggestions: ['Leggi A', 'Scrivi B', 'Guida C'] },
  en: { text: 'Ask me to read data', suggestions: ['Read A', 'Write B', 'Guide C'] },
}

beforeAll(async () => {
  i18n.addResourceBundle('it', EMPTY_SCREEN_NAMESPACE, aiAssistantEmptyScreenIt, true, true)
  i18n.addResourceBundle('en', EMPTY_SCREEN_NAMESPACE, aiAssistantEmptyScreenEn, true, true)
  await i18n.changeLanguage('it')
})

describe('EmptyScreenSection', () => {
  it('shows the text and three suggestions of each language', () => {
    render(<EmptyScreenSection value={VALUE} onSave={vi.fn()} isSaving={false} />)

    expect(screen.getAllByRole('textbox')).toHaveLength(8)
    expect(screen.getByDisplayValue('Chiedimi di leggere i dati')).toBeInTheDocument()
    expect(screen.getByDisplayValue('Guide C')).toBeInTheDocument()
  })

  it('saves the edited values of both languages', async () => {
    const onSave = vi.fn()
    render(<EmptyScreenSection value={VALUE} onSave={onSave} isSaving={false} />)

    fireEvent.change(screen.getByDisplayValue('Scrivi B'), { target: { value: 'Cambia B' } })
    fireEvent.click(screen.getByRole('button', { name: 'Salva' }))

    await waitFor(() => expect(onSave).toHaveBeenCalledTimes(1))
    expect(onSave).toHaveBeenCalledWith({
      ...VALUE,
      it: { ...VALUE.it, suggestions: ['Leggi A', 'Cambia B', 'Guida C'] },
    })
  })

  it('does not save an empty suggestion and says why', async () => {
    const onSave = vi.fn()
    render(<EmptyScreenSection value={VALUE} onSave={onSave} isSaving={false} />)

    fireEvent.change(screen.getByDisplayValue('Read A'), { target: { value: '  ' } })
    fireEvent.click(screen.getByRole('button', { name: 'Salva' }))

    expect(await screen.findByText('Campo obbligatorio.')).toBeInTheDocument()
    expect(onSave).not.toHaveBeenCalled()
  })

  it('does not save a text over the limit', async () => {
    const onSave = vi.fn()
    render(<EmptyScreenSection value={VALUE} onSave={onSave} isSaving={false} />)

    fireEvent.change(screen.getByDisplayValue('Chiedimi di leggere i dati'), { target: { value: 'x'.repeat(601) } })
    fireEvent.click(screen.getByRole('button', { name: 'Salva' }))

    expect(await screen.findByText('Al massimo 600 caratteri.')).toBeInTheDocument()
    expect(onSave).not.toHaveBeenCalled()
  })

  it('disables the button while saving', () => {
    render(<EmptyScreenSection value={VALUE} onSave={vi.fn()} isSaving />)

    expect(screen.getByRole('button', { name: 'Salvataggio...' })).toBeDisabled()
  })
})
