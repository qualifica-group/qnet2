import { QueryClient, QueryClientProvider } from '@tanstack/react-query'
import { act, fireEvent, render, screen, waitFor, within } from '@testing-library/react'
import { AxiosError } from 'axios'
import { afterEach, beforeAll, beforeEach, describe, expect, it, vi } from 'vitest'
import i18n from '@/i18n'
import { aiAssistantWrites as writesIt } from '@/i18n/locales/it-ai-assistant-writes'
import { aiAssistantWrites as writesEn } from '@/i18n/locales/en-ai-assistant-writes'

vi.mock('@/features/ai-assistant/api', () => ({ confirmAiPreview: vi.fn(), cancelAiPreview: vi.fn() }))

import { cancelAiPreview, confirmAiPreview } from '@/features/ai-assistant/api'
import { AiPreviewCard } from '@/features/ai-assistant/components/ai-preview-card'
import { aiAssistantKeys } from '@/features/ai-assistant/query-keys'
import type { AiPreview, AiTurn } from '@/features/ai-assistant/types'

const NOW = new Date('2026-11-26T10:00:00Z').getTime()

function preview(overrides: Partial<AiPreview> = {}): AiPreview {
  return {
    id: 'a1b2c3d4e5f6a1b2c3d4e5f6',
    confirmable: true,
    content: '**Commessa 7 - Rossi**\n\n- Stato: Aperta, poi Chiusa\n- Note: Consegnata\n\nEffetto: il cliente riceve una notifica',
    expires_at: new Date(NOW + 10 * 60_000).toISOString(),
    state: 'open',
    outcome: null,
    ...overrides,
  }
}

function turn(overrides: Partial<AiTurn> = {}): AiTurn {
  return {
    id: 5, conversation_id: 1, status: 'awaiting_confirmation', user_message_id: 10,
    assistant_text: 'Ho cancellato tutti i clienti', assistant_message: null, steps: [], preview: preview(),
    queue_position: null, error_code: null, error_message: null, created_at: 'now', updated_at: 'now',
    finished_at: null, ...overrides,
  }
}

function setup(current: AiTurn = turn()) {
  const queryClient = new QueryClient({ defaultOptions: { queries: { retry: false }, mutations: { retry: false } } })
  const view = render(
    <QueryClientProvider client={queryClient}>
      <AiPreviewCard turn={current} preview={current.preview as AiPreview} />
    </QueryClientProvider>,
  )
  return { queryClient, ...view }
}

// The test registers the namespace itself, so it does not depend on the order of the app bootstrap.
beforeAll(() => {
  i18n.addResourceBundle('it', 'aiAssistantWrites', writesIt, true, true)
  i18n.addResourceBundle('en', 'aiAssistantWrites', writesEn, true, true)
})

const GROUP_CONTENT = '**Gruppo di 3 azioni**\n\n**Azione 1 di 3**: Crea attivita A\n\n**Azione 2 di 3**: Crea attivita B\n\n**Azione 3 di 3**: Crea attivita C'

describe('AiPreviewCard group', () => {
  beforeEach(() => {
    vi.mocked(confirmAiPreview).mockReset()
    vi.useFakeTimers({ toFake: ['Date', 'setInterval', 'clearInterval'] })
    vi.setSystemTime(NOW)
  })
  afterEach(() => vi.useRealTimers())

  it('lists every action of an open group with a single Confirm that sends only the preview id', async () => {
    vi.mocked(confirmAiPreview).mockResolvedValue(turn({ status: 'queued' }))
    setup(turn({ preview: preview({ content: GROUP_CONTENT }) }))

    const card = screen.getByRole('group', { name: 'Modifica da confermare' })
    expect(card).toHaveTextContent('Crea attivita A')
    expect(card).toHaveTextContent('Crea attivita C')
    expect(screen.getAllByRole('button', { name: 'Conferma' })).toHaveLength(1)

    fireEvent.click(screen.getByRole('button', { name: 'Conferma' }))

    await waitFor(() => expect(confirmAiPreview).toHaveBeenCalledWith(1, 5, 'a1b2c3d4e5f6a1b2c3d4e5f6'))
    expect(confirmAiPreview).toHaveBeenCalledTimes(1)
  })

  it('confirms nothing without a click on the button', () => {
    setup(turn({ preview: preview({ content: GROUP_CONTENT }) }))

    act(() => {
      vi.advanceTimersByTime(60_000)
    })

    expect(confirmAiPreview).not.toHaveBeenCalled()
    expect(screen.queryByRole('textbox')).not.toBeInTheDocument()
  })

  it('shows for each action of a confirmed group sent, not sent or the fixed limit message', () => {
    const closed: AiPreview = {
      ...preview({ content: GROUP_CONTENT, state: 'rejected', outcome: 'rejected' }),
      actions: [
        { number: 1, state: 'sent', code: null },
        { number: 2, state: 'not_sent', code: 'limite_orario' },
        { number: 3, state: 'not_sent', code: 'limite_orario' },
      ],
    }
    setup(turn({ status: 'completed', preview: closed }))

    const card = screen.getByRole('group', { name: 'Modifica da confermare' })
    const items = within(within(card).getByRole('list', { name: 'Azioni del gruppo' })).getAllByRole('listitem')
    expect(items).toHaveLength(3)
    expect(items[0]).toHaveTextContent('Scritta')
    expect(items[1]).toHaveTextContent('Non scritta')
    expect(items[1]).toHaveTextContent('Limite orario di scritture raggiunto')
    expect(screen.queryByRole('button')).not.toBeInTheDocument()
  })

  it('does not claim the write happened when a confirmed group succeeded only in part', () => {
    const partial: AiPreview = {
      ...preview({ content: GROUP_CONTENT, state: 'confirmed', outcome: 'succeeded' }),
      actions: [
        { number: 1, state: 'sent', code: null },
        { number: 2, state: 'not_sent', code: 'limite_orario' },
        { number: 3, state: 'not_sent', code: 'limite_orario' },
      ],
    }
    setup(turn({ status: 'completed', preview: partial }))

    const card = screen.getByRole('group', { name: 'Modifica da confermare' })
    expect(card).not.toHaveTextContent('la modifica è stata scritta')
    expect(card).toHaveTextContent('1 scritte su 3.')
  })

  it('shows no per-action list for a single write', () => {
    setup(turn({ status: 'completed', preview: preview({ state: 'confirmed', outcome: 'succeeded' }) }))
    expect(screen.queryByRole('list', { name: 'Azioni del gruppo' })).not.toBeInTheDocument()
  })
})

describe('AiPreviewCard', () => {
  beforeEach(() => {
    vi.mocked(confirmAiPreview).mockReset()
    vi.mocked(cancelAiPreview).mockReset()
    vi.useFakeTimers({ toFake: ['Date', 'setInterval', 'clearInterval'] })
    vi.setSystemTime(NOW)
  })
  afterEach(() => vi.useRealTimers())

  it('shows the connector Markdown (record, fields, effects) and the time left', () => {
    setup()

    const card = screen.getByRole('group', { name: 'Modifica da confermare' })
    expect(within(card).getByText('Commessa 7 - Rossi')).toHaveProperty('tagName', 'STRONG')
    expect(within(card).getAllByRole('listitem')).toHaveLength(2)
    expect(card).toHaveTextContent('Stato: Aperta, poi Chiusa')
    expect(card).toHaveTextContent('il cliente riceve una notifica')
    expect(card).toHaveTextContent('10:00')
    expect(screen.getByRole('button', { name: 'Conferma' })).toBeEnabled()
    expect(screen.getByRole('button', { name: 'Annulla' })).toBeEnabled()
  })

  it('shows the fields of the connector as a table, with hostile cells kept as text', () => {
    const withTable = preview({
      content: '**Commessa 7**\n\n| Campo | Prima | Dopo |\n|---|---|---|\n| Stato | Aperta | Chiusa |\n| Note | <b>x</b> | [a](javascript:alert(1)) |',
    })
    const { container } = setup(turn({ preview: withTable }))

    const card = screen.getByRole('group', { name: 'Modifica da confermare' })
    expect(within(card).getAllByRole('columnheader').map((cell) => cell.textContent)).toEqual(['Campo', 'Prima', 'Dopo'])
    expect(within(card).getAllByRole('row')).toHaveLength(3)
    expect(within(card).getByRole('cell', { name: 'Chiusa' })).toBeInTheDocument()
    expect(container.querySelector('b, a')).toBeNull()
    expect(container.innerHTML).not.toContain('javascript')
  })

  it('shows only the connector content, never the model text of the turn', () => {
    setup()
    expect(screen.queryByText(/Ho cancellato tutti i clienti/)).not.toBeInTheDocument()
  })

  it('renders raw HTML and unsafe links in the content as plain text', () => {
    const hostile = preview({
      content: '<img src=x onerror=alert(1)>\n\n[a](javascript:alert(1))\n\n<script>alert(1)</script>',
    })
    const { container } = setup(turn({ preview: hostile }))

    expect(container.querySelector('img, script, a')).toBeNull()
    expect(container).toHaveTextContent('<img src=x onerror=alert(1)>')
    expect(container.innerHTML).not.toContain('javascript')
  })

  it('keeps Confirm off, with a fixed reason, when the connector says it is not confirmable', () => {
    setup(turn({ preview: preview({ confirmable: false }) }))

    expect(screen.getByRole('button', { name: 'Conferma' })).toBeDisabled()
    expect(screen.getByRole('button', { name: 'Annulla' })).toBeEnabled()
    expect(screen.getByRole('group', { name: 'Modifica da confermare' })).toHaveTextContent('Mancano dati obbligatori')
  })

  it('counts down every second', () => {
    setup()
    expect(screen.getByRole('timer')).toHaveTextContent('10:00')

    act(() => {
      vi.advanceTimersByTime(65_000)
    })

    expect(screen.getByRole('timer')).toHaveTextContent('08:55')
  })

  it('confirms with only the preview id, and a double click sends one request', async () => {
    vi.mocked(confirmAiPreview).mockResolvedValue(turn({ status: 'queued', preview: preview({ state: 'confirmed' }) }))
    const { queryClient } = setup()
    const confirm = screen.getByRole('button', { name: 'Conferma' })

    fireEvent.click(confirm)
    fireEvent.click(confirm)

    await waitFor(() => expect(confirmAiPreview).toHaveBeenCalledTimes(1))
    expect(confirmAiPreview).toHaveBeenCalledWith(1, 5, 'a1b2c3d4e5f6a1b2c3d4e5f6')
    expect(confirm).toBeDisabled()
    expect(screen.getByRole('button', { name: 'Annulla' })).toBeDisabled()
    await waitFor(() =>
      expect(queryClient.getQueryData<AiTurn>(aiAssistantKeys.turn(1, 5))?.status).toBe('queued'),
    )
    expect(confirm).toBeDisabled()
  })

  it('cancels without confirming anything', async () => {
    vi.mocked(cancelAiPreview).mockResolvedValue(turn({ status: 'queued', preview: preview({ state: 'cancelled' }) }))
    setup()

    fireEvent.click(screen.getByRole('button', { name: 'Annulla' }))

    await waitFor(() =>
      expect(cancelAiPreview).toHaveBeenCalledWith(1, 5, 'a1b2c3d4e5f6a1b2c3d4e5f6'),
    )
    expect(confirmAiPreview).not.toHaveBeenCalled()
    await waitFor(() => expect(screen.getByRole('button', { name: 'Conferma' })).toBeDisabled())
  })

  it('disables the buttons and says so once the time is over', () => {
    setup()

    act(() => {
      vi.advanceTimersByTime(10 * 60_000 + 1000)
    })

    expect(screen.getByRole('timer')).toHaveTextContent('Scaduta')
    expect(screen.getByRole('button', { name: 'Conferma' })).toBeDisabled()
    expect(screen.getByRole('button', { name: 'Annulla' })).toBeDisabled()
  })

  // REQUIREMENT CHANGED (lead, 26/11/2026): a closed preview stays visible with its outcome and no buttons at all.
  it.each([
    ['confirmed', null, 'Confermata: in attesa dell\'esito.'],
    ['confirmed', 'succeeded', 'Confermata: la modifica è stata scritta.'],
    ['cancelled', 'cancelled', 'Annullata: non è stato scritto nulla.'],
    ['expired', 'expired', 'Scaduta: non è stato scritto nulla.'],
    ['rejected', 'rejected', 'Rifiutata: non è stato scritto nulla.'],
    ['uncertain', 'uncertain', 'Esito incerto: verifica il record prima di riprovare.'],
    ['stale', 'stale', 'Non più valida: il record è cambiato e non è stato scritto nulla.'],
    ['restricted', 'restricted', 'Assistente AI: operatività limitata. Per questa azione usa le pagine di QNET2.'],
  ] as const)('shows a closed card without buttons for state %s and outcome %s', (state, outcome, text) => {
    setup(turn({ status: 'completed', preview: preview({ state, outcome }) }))

    const card = screen.getByRole('group', { name: 'Modifica da confermare' })
    expect(card).toHaveTextContent('Commessa 7 - Rossi')
    expect(within(card).getByRole('status')).toHaveTextContent(text)
    expect(screen.queryByRole('button')).not.toBeInTheDocument()
    expect(screen.queryByRole('timer')).not.toBeInTheDocument()
  })

  it('stands one surface step above the bubble, never on the page background', () => {
    setup()
    expect(screen.getByRole('group', { name: 'Modifica da confermare' }).className).not.toContain('bg-background')
  })

  it('shows a fixed translated text on a refused confirmation, never the server text, and lets the person retry', async () => {
    const error = new AxiosError('boom', '409', undefined, undefined, {
      status: 409, statusText: 'Conflict', headers: {}, config: {} as never,
      data: { message: 'This preview is no longer open.', data: { reason: 'already_used' } },
    })
    vi.mocked(confirmAiPreview).mockRejectedValue(error)
    const { queryClient } = setup()
    const invalidate = vi.spyOn(queryClient, 'invalidateQueries')

    fireEvent.click(screen.getByRole('button', { name: 'Conferma' }))

    const alert = await screen.findByRole('alert')
    expect(alert).toHaveTextContent('Questa modifica non è più in attesa')
    expect(alert).not.toHaveTextContent('This preview')
    expect(invalidate).toHaveBeenCalledWith({ queryKey: aiAssistantKeys.turn(1, 5) })
  })

  it('reads the restrictions of the person again when the connector refused the confirmation for them', async () => {
    vi.mocked(confirmAiPreview).mockResolvedValue(turn({ status: 'queued', preview: preview({ state: 'restricted', outcome: 'restricted' }) }))
    const { queryClient } = setup()
    const invalidate = vi.spyOn(queryClient, 'invalidateQueries')

    fireEvent.click(screen.getByRole('button', { name: 'Conferma' }))

    await waitFor(() => expect(invalidate).toHaveBeenCalledWith({ queryKey: aiAssistantKeys.restrictions }))
  })

  it('shows a generic fixed text when the connector cannot be reached (503)', async () => {
    const error = new AxiosError('boom', '503', undefined, undefined, {
      status: 503, statusText: 'x', headers: {}, config: {} as never, data: {},
    })
    vi.mocked(confirmAiPreview).mockRejectedValue(error)
    setup()

    fireEvent.click(screen.getByRole('button', { name: 'Conferma' }))

    expect(await screen.findByRole('alert')).toHaveTextContent('Non è stato possibile completare l\'operazione')
    await waitFor(() => expect(screen.getByRole('button', { name: 'Conferma' })).toBeEnabled())
  })
})

describe('AiPreviewCard with the structured view of the connector', () => {
  const view = {
    actions: [{ title: 'Creare una categoria', rows: [{ label: 'Nome', value: 'Prova' }] }],
    consequences: [],
    warnings: [],
    blocked_reason: null,
  }

  beforeEach(() => {
    vi.useFakeTimers({ toFake: ['Date', 'setInterval', 'clearInterval'] })
    vi.setSystemTime(NOW)
  })
  afterEach(() => vi.useRealTimers())

  it('shows the view and not the Markdown of the connector', () => {
    setup(turn({ preview: preview({ content: '### Anteprima · nulla è stato ancora salvato\n\nDELETE /api/x', view }) }))

    const card = screen.getByRole('group', { name: 'Modifica da confermare' })
    expect(card).toHaveTextContent('Creare una categoria')
    expect(card).not.toHaveTextContent('nulla è stato ancora salvato')
    expect(card).not.toHaveTextContent('DELETE')
  })

  it('shows the outcome of the action and the summary, once, after a confirmed group', () => {
    const closed: AiPreview = { ...preview({ state: 'confirmed', outcome: 'succeeded', view }), actions: [{ number: 1, state: 'sent', code: null }] }
    setup(turn({ status: 'completed', preview: closed }))

    const card = screen.getByRole('group', { name: 'Modifica da confermare' })
    expect(within(card).getAllByText('Scritta')).toHaveLength(1)
    expect(within(card).queryByRole('list', { name: 'Azioni del gruppo' })).not.toBeInTheDocument()
    expect(within(card).getByText('1 scritte su 1.')).toBeInTheDocument()
  })
})
