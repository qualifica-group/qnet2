import { QueryClient, QueryClientProvider } from '@tanstack/react-query'
import { fireEvent, render, screen, waitFor, within } from '@testing-library/react'
import { describe, expect, it, vi } from 'vitest'
import i18n from '@/i18n'

vi.mock('@/features/ai-assistant/api', () => ({ confirmAiPreview: vi.fn(), cancelAiPreview: vi.fn() }))

import { confirmAiPreview } from '@/features/ai-assistant/api'
import { AiTurnStatus } from '@/features/ai-assistant/components/ai-turn-status'
import type { AiPreview, AiTurn, AiTurnStatus as Status } from '@/features/ai-assistant/types'

function turn(status: Status, overrides: Partial<AiTurn> = {}): AiTurn {
  return {
    id: 5, conversation_id: 1, status, user_message_id: 10, assistant_text: '', assistant_message: null,
    steps: [], preview: null, queue_position: null, error_code: null, error_message: null,
    created_at: 'now', updated_at: 'now', finished_at: null, ...overrides,
  }
}

describe('AiTurnStatus', () => {
  it('shows the queued state, with the position when the server sends it', () => {
    const { rerender } = render(<AiTurnStatus turn={turn('queued')} />)
    expect(screen.getByRole('status')).toHaveTextContent('In coda: l\'assistente inizia a breve.')

    rerender(<AiTurnStatus turn={turn('queued', { queue_position: 3 })} />)
    expect(screen.getByRole('status')).toHaveTextContent('In coda, posizione 3')
  })

  it('shows the partial text, with the steps and their state, while running', () => {
    render(
      <AiTurnStatus
        turn={turn('running', {
          assistant_text: 'Ecco **le commesse**',
          steps: [
            { index: 0, tool: 'search_operations', label: 'Cerco l\'operazione', state: 'done' },
            { index: 1, tool: 'list_records', label: 'Leggo le commesse', state: 'running' },
          ],
        })}
      />,
    )

    const steps = screen.getByRole('list', { name: 'Passi dell\'assistente' })
    const items = within(steps).getAllByRole('listitem')
    expect(items[0]).toHaveTextContent('Cerco l\'operazione')
    expect(items[0]).toHaveTextContent('completato')
    expect(items[1]).toHaveTextContent('Leggo le commesse')
    expect(items[1]).toHaveTextContent('in corso')
    expect(screen.getByText('le commesse')).toHaveProperty('tagName', 'STRONG')
  })

  it('shows the typing hint while running with neither text nor steps', () => {
    render(<AiTurnStatus turn={turn('running')} />)
    expect(screen.getByRole('status')).toHaveTextContent('L\'assistente sta scrivendo...')
  })

  it('keeps the closed card with its outcome once the turn is over', () => {
    const preview: AiPreview = {
      id: 'p1', confirmable: true, content: 'Record 1: uno, poi due',
      expires_at: new Date(Date.now() - 1000).toISOString(), state: 'expired', outcome: 'expired',
    }
    render(
      <QueryClientProvider client={new QueryClient()}>
        <AiTurnStatus turn={turn('completed', { preview, assistant_text: 'Non ho scritto nulla' })} />
      </QueryClientProvider>,
    )

    expect(screen.getByRole('group', { name: 'Modifica da confermare' })).toHaveTextContent('Scaduta: non è stato scritto nulla.')
    expect(screen.queryByRole('button', { name: 'Conferma' })).not.toBeInTheDocument()
    expect(screen.getByText('Non ho scritto nulla')).toBeInTheDocument()
  })

  it.each([
    ['succeeded', 'confirmed', 'la modifica è stata scritta'],
    ['uncertain', 'uncertain', 'Esito incerto'],
  ] as const)('keeps the closed card with its %s outcome while the turn is queued again', (outcome, state, text) => {
    const preview: AiPreview = {
      id: 'p1', confirmable: true, content: 'Record 1: uno, poi due',
      expires_at: new Date(Date.now() + 600_000).toISOString(), state, outcome,
    }
    render(
      <QueryClientProvider client={new QueryClient()}>
        <AiTurnStatus turn={turn('queued', { preview })} />
      </QueryClientProvider>,
    )

    expect(screen.getByRole('group', { name: 'Modifica da confermare' })).toHaveTextContent(text)
    expect(screen.queryByRole('button', { name: 'Conferma' })).not.toBeInTheDocument()
    expect(screen.getByText(/In coda/)).toBeInTheDocument()
  })

  it('shows the preview card with Confirm and Cancel while waiting for the confirmation', () => {
    const preview: AiPreview = {
      id: 'p1', confirmable: true, content: 'Record 1: uno, poi due',
      expires_at: new Date(Date.now() + 600_000).toISOString(), state: 'open', outcome: null,
    }
    const queryClient = new QueryClient()
    render(
      <QueryClientProvider client={queryClient}>
        <AiTurnStatus turn={turn('awaiting_confirmation', { preview, assistant_text: 'Testo del modello' })} />
      </QueryClientProvider>,
    )

    expect(screen.getByRole('status')).toHaveTextContent('aspetta la tua conferma')
    expect(screen.getByRole('group', { name: 'Modifica da confermare' })).toHaveTextContent('Record 1')
    expect(screen.getByRole('button', { name: 'Conferma' })).toBeInTheDocument()
    expect(screen.getByRole('button', { name: 'Annulla' })).toBeInTheDocument()
    expect(screen.queryByText('Testo del modello')).not.toBeInTheDocument()
  })

  it('unlocks the buttons when a new preview replaces the one just confirmed', async () => {
    const open = (id: string): AiPreview => ({
      id, confirmable: true, content: 'Record 1', expires_at: new Date(Date.now() + 600_000).toISOString(), state: 'open', outcome: null,
    })
    vi.mocked(confirmAiPreview).mockResolvedValue(turn('queued'))
    const queryClient = new QueryClient()
    const view = (id: string) => (
      <QueryClientProvider client={queryClient}>
        <AiTurnStatus turn={turn('awaiting_confirmation', { preview: open(id) })} />
      </QueryClientProvider>
    )
    const { rerender } = render(view('p1'))
    fireEvent.click(screen.getByRole('button', { name: 'Conferma' }))
    await waitFor(() => expect(screen.getByRole('button', { name: 'Conferma' })).toBeDisabled())

    rerender(view('p2'))

    expect(screen.getByRole('button', { name: 'Conferma' })).toBeEnabled()
  })

  it('shows no card, and no buttons, when the awaiting turn carries no preview', () => {
    render(<AiTurnStatus turn={turn('awaiting_confirmation')} />)
    expect(screen.queryByRole('button')).not.toBeInTheDocument()
  })

  it('shows a fixed translated text per error code, never the server text', () => {
    render(
      <AiTurnStatus
        turn={turn('failed', { error_code: 'turn_timeout', error_message: 'English server text', assistant_text: 'Parziale' })}
      />,
    )
    expect(screen.getByRole('alert')).toHaveTextContent('la richiesta ha richiesto troppo tempo')
    expect(screen.queryByText('English server text')).not.toBeInTheDocument()
    expect(screen.getByText('Parziale')).toBeInTheDocument()
  })

  it.each([
    ['failed', null, 'L\'assistente si è fermato. Il tuo messaggio è salvato'],
    ['cancelled', null, 'La richiesta è stata annullata'],
    ['limit_reached', 'limit_person', 'Hai raggiunto il tuo limite di spesa dell\'assistente.'],
    ['failed', 'not_a_known_code' as never, 'L\'assistente si è fermato. Il tuo messaggio è salvato'],
  ] as const)('falls back to the state text: %s / %s', (status, code, text) => {
    render(<AiTurnStatus turn={turn(status, { error_code: code })} />)
    expect(screen.getByRole('alert')).toHaveTextContent(text)
  })

  it('keeps the limit notice out of the bubble of the paid answer before the saved message replaces it', () => {
    render(<AiTurnStatus turn={turn('limit_reached', { assistant_text: 'La risposta pagata', error_code: 'limit_person' })} />)
    const bubbles = screen.getAllByRole('listitem')
    expect(bubbles).toHaveLength(2)
    expect(bubbles[0]).toHaveTextContent(/^La risposta pagata$/)
    expect(within(bubbles[1]).getByRole('alert')).toHaveTextContent('Hai raggiunto il tuo limite di spesa dell\'assistente.')
  })

  it('keeps the final text of a completed turn until the saved message replaces it', () => {
    render(<AiTurnStatus turn={turn('completed', { assistant_text: 'Fatto' })} />)
    expect(screen.getByText('Fatto')).toBeInTheDocument()
    expect(screen.queryByRole('alert')).not.toBeInTheDocument()
    expect(screen.queryByRole('status')).not.toBeInTheDocument()
  })

  describe('limit texts', () => {
    const RESETS = { resets_at: '2026-12-13T23:00:00+00:00', function_name: null }
    const WHEN = 'Si azzera lunedì 14 dicembre alle 00:00.'

    it.each([
      ['person', 'limit_person', RESETS, `Hai raggiunto il tuo limite di spesa dell'assistente. ${WHEN}`],
      ['function', 'limit_function', { ...RESETS, function_name: 'Formazione' }, `La funzione Formazione ha raggiunto il limite di spesa dell'assistente. ${WHEN}`],
      ['company', 'limit_total', RESETS, `L'azienda ha raggiunto il limite di spesa dell'assistente. ${WHEN}`],
    ] as const)('reads the %s limit with the day and hour of the reset in Italian time', (_name, code, limit, text) => {
      render(<AiTurnStatus turn={turn('limit_reached', { error_code: code, limit })} />)
      expect(screen.getByRole('alert')).toHaveTextContent(text)
    })

    it('reads a limit at zero without a date', () => {
      render(<AiTurnStatus turn={turn('limit_reached', { error_code: 'limit_blocked' })} />)
      expect(screen.getByRole('alert')).toHaveTextContent("L'assistente non è disponibile per te. Chiedi a chi amministra QNET2.")
      expect(screen.getByRole('alert')).not.toHaveTextContent('azzera')
    })

    it.each(['limit_person', 'limit_function', 'limit_total'] as const)('reads a %s turn saved without a date, with the text without a date', (code) => {
      render(<AiTurnStatus turn={turn('limit_reached', { error_code: code })} />)
      const text = screen.getByRole('alert').textContent ?? ''
      expect(text).toContain('limite di spesa')
      expect(text).not.toMatch(/azzera|mensile|[$€]|\d/)
    })

    it('reads the text in English with the English day name', async () => {
      await i18n.changeLanguage('en')
      try {
        render(<AiTurnStatus turn={turn('limit_reached', { error_code: 'limit_total', limit: RESETS })} />)
        expect(screen.getByRole('alert')).toHaveTextContent('The company has reached the assistant spending limit. It resets on Monday 14 December at 00:00.')
      } finally {
        await i18n.changeLanguage('it')
      }
    })
  })
})
