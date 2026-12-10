import { describe, expect, it, vi } from 'vitest'
import { fireEvent, screen } from '@testing-library/react'
import { AiEmptyState } from '@/features/ai-assistant/components/ai-empty-state'
import { renderWithProviders } from '@/features/ai-assistant/components/ai-test-support'

/** Ticket 10: the empty screen shows the configured text and suggestions, or today's texts. */

const TEXT = 'Chiedimi di leggere o cambiare i tuoi dati'
const SUGGESTIONS = ['Mostrami le mie attività', 'Sposta la scadenza', 'Come si crea una commessa?']
const PRIVACY = /inviati a un servizio AI esterno/

describe('AiEmptyState', () => {
  it('shows the configured text and suggestions', () => {
    renderWithProviders(<AiEmptyState text={TEXT} suggestions={SUGGESTIONS} onPickSuggestion={vi.fn()} />)

    expect(screen.getByText(TEXT)).toBeInTheDocument()
    for (const suggestion of SUGGESTIONS) {
      expect(screen.getByRole('button', { name: suggestion })).toBeInTheDocument()
    }
    expect(screen.queryByRole('button', { name: 'Come si crea una nuova commessa?' })).toBeNull()
  })

  it('passes the clicked suggestion to the draft', () => {
    const onPick = vi.fn()
    renderWithProviders(<AiEmptyState text={TEXT} suggestions={SUGGESTIONS} onPickSuggestion={onPick} />)

    fireEvent.click(screen.getByRole('button', { name: 'Sposta la scadenza' }))

    expect(onPick).toHaveBeenCalledWith('Sposta la scadenza')
  })

  it('falls back to the texts of today when nothing is configured', () => {
    renderWithProviders(<AiEmptyState onPickSuggestion={vi.fn()} />)

    expect(screen.getByText(/Chiedimi di leggere o cambiare i tuoi dati/)).toBeInTheDocument()
    expect(screen.getByRole('button', { name: 'Come si crea una nuova commessa?' })).toBeInTheDocument()
    expect(screen.getAllByRole('button')).toHaveLength(3)
  })

  it('renders equal suggestions without duplicate React keys', () => {
    const error = vi.spyOn(console, 'error').mockImplementation(() => {})
    renderWithProviders(<AiEmptyState suggestions={['Uguale', 'Uguale']} onPickSuggestion={vi.fn()} />)

    expect(screen.getAllByRole('button', { name: 'Uguale' })).toHaveLength(2)
    expect(error).not.toHaveBeenCalled()
    error.mockRestore()
  })

  it('falls back when the configured values are empty or null', () => {
    renderWithProviders(<AiEmptyState text={null} suggestions={[]} onPickSuggestion={vi.fn()} />)

    expect(screen.getByText('Chiedimi di leggere o cambiare i tuoi dati, oppure come si fa qualcosa in QNET2')).toBeInTheDocument()
    expect(screen.getAllByRole('button').map((button) => button.textContent)).toEqual([
      'Mostrami le mie attività aperte di questa settimana',
      'Sposta al prossimo lunedì la scadenza della mia attività più urgente',
      'Come si crea una nuova commessa?',
    ])
  })

  it('keeps the notice about data sent to an external service', () => {
    renderWithProviders(<AiEmptyState text={TEXT} suggestions={SUGGESTIONS} onPickSuggestion={vi.fn()} />)

    expect(screen.getByText(PRIVACY)).toBeInTheDocument()
  })
})
