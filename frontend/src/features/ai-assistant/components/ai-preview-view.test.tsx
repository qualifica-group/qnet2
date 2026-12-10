import { render, screen, within } from '@testing-library/react'
import { beforeAll, describe, expect, it } from 'vitest'
import i18n from '@/i18n'
import { aiAssistantWrites as writesEn } from '@/i18n/locales/en-ai-assistant-writes'
import { aiAssistantWrites as writesIt } from '@/i18n/locales/it-ai-assistant-writes'
import { AiPreviewBody } from '@/features/ai-assistant/components/ai-preview-view'
import type { AiPreview, AiPreviewView } from '@/features/ai-assistant/types'

// The test registers the namespace itself, so it does not depend on the order of the app bootstrap.
beforeAll(() => {
  i18n.addResourceBundle('it', 'aiAssistantWrites', writesIt, true, true)
  i18n.addResourceBundle('en', 'aiAssistantWrites', writesEn, true, true)
})

const view: AiPreviewView = {
  actions: [1, 2, 3].map((n) => ({
    title: 'Creare una categoria',
    rows: [
      { label: 'Nome', value: `Prova ${n}` },
      { label: 'Attivo', value: 'sì' },
    ],
  })),
  consequences: ['nasce 1 categoria in coda. Si può annullare.'],
  warnings: [],
  blocked_reason: null,
}

function preview(overrides: Partial<AiPreview> = {}): AiPreview {
  return {
    id: 'a1b2c3d4e5f6a1b2c3d4e5f6', confirmable: true, content: 'raw', expires_at: 'x', state: 'open', outcome: null, view, ...overrides,
  }
}

const sections = () => screen.getAllByRole('region')

describe('AiPreviewBody, open', () => {
  it('shows per action the title and the values, the consequences once, and no state of preview', () => {
    const { container } = render(<AiPreviewBody view={view} preview={preview()} />)

    expect(sections()).toHaveLength(3)
    expect(within(sections()[1]).getByText('Azione 2 di 3: Creare una categoria')).toBeInTheDocument()
    expect(within(sections()[1]).getByRole('cell', { name: 'Prova 2' })).toBeInTheDocument()
    expect(screen.getAllByText(/nasce 1 categoria in coda/)).toHaveLength(1)
    expect(container).toHaveTextContent('Gruppo di 3 azioni')
    expect(container).not.toHaveTextContent('nulla è stato ancora salvato')
    expect(container).not.toHaveTextContent('Scritta')
  })

  it('keeps the line breaks of a multi-line value', () => {
    render(<AiPreviewBody view={{ ...view, actions: [{ title: 'Nota', rows: [{ label: 'Testo', value: 'riga 1\nriga 2' }] }] }} preview={preview()} />)

    expect(screen.getByRole('cell', { name: /riga 1/ }).className).toContain('whitespace-pre-line')
  })

  it('shows a single action without the position', () => {
    render(<AiPreviewBody view={{ ...view, actions: [view.actions[0]] }} preview={preview()} />)

    expect(screen.getByText('Creare una categoria')).toBeInTheDocument()
    expect(screen.queryByText(/Gruppo di/)).not.toBeInTheDocument()
  })

  it('shows the warnings and the reason a preview cannot be confirmed, as plain text', () => {
    render(<AiPreviewBody view={{ ...view, warnings: ['Attenzione, possibile duplicato.'], blocked_reason: 'manca 1 campo obbligatorio.' }} preview={preview()} />)
    expect(screen.getByText('Attenzione, possibile duplicato.')).toBeInTheDocument()
    expect(screen.getByText('manca 1 campo obbligatorio.')).toBeInTheDocument()
  })

  it('shows a value with Markdown or HTML characters as it is', () => {
    const rows = [{ label: 'Nome', value: '**x** <b>y</b>' }]
    render(<AiPreviewBody view={{ ...view, actions: [{ title: 'A', rows }] }} preview={preview()} />)
    expect(screen.getByRole('cell', { name: '**x** <b>y</b>' })).toBeInTheDocument()
  })
})

describe('AiPreviewBody, after the decision: the outcome of each action', () => {
  const OUTCOME = /^(Scritta|Non scritta|Esito incerto: verificare|Annullata|Scaduta|Written)$/
  const labels = () => sections().map((section) => within(section).getByText(OUTCOME).textContent)

  it('positive: every action is written', () => {
    render(<AiPreviewBody view={view} preview={preview({ state: 'confirmed', outcome: 'succeeded' })} />)
    expect(labels()).toEqual(['Scritta', 'Scritta', 'Scritta'])
    expect(screen.queryByText(/Gruppo di/)).not.toBeInTheDocument()
  })

  it('failed action: written, not written with the reason, not written because of the interruption', () => {
    const actions = [
      { number: 1, state: 'sent' as const, code: null },
      { number: 2, state: 'not_sent' as const, code: 'limite_orario' },
      { number: 3, state: 'not_sent' as const, code: 'gruppo_interrotto' },
    ]
    render(<AiPreviewBody view={view} preview={preview({ state: 'confirmed', outcome: 'succeeded', actions })} />)

    expect(labels()[0]).toBe('Scritta')
    expect(labels()[1]).toContain('Non scritta')
    expect(sections()[1]).toHaveTextContent('Limite orario di scritture raggiunto')
    expect(sections()[2]).toHaveTextContent('Una azione precedente del gruppo si è interrotta')
  })

  it('uncertain outcome', () => {
    render(<AiPreviewBody view={view} preview={preview({ state: 'uncertain', outcome: 'uncertain', actions: [1, 2, 3].map((number) => ({ number, state: 'uncertain' as const, code: 'esito_incerto' })) })} />)
    expect(labels()).toEqual(['Esito incerto: verificare', 'Esito incerto: verificare', 'Esito incerto: verificare'])
  })

  it('cancelled and expired', () => {
    const { rerender } = render(<AiPreviewBody view={view} preview={preview({ state: 'cancelled', outcome: 'cancelled' })} />)
    expect(labels()).toEqual(['Annullata', 'Annullata', 'Annullata'])

    rerender(<AiPreviewBody view={view} preview={preview({ state: 'expired', outcome: 'expired' })} />)
    expect(labels()).toEqual(['Scaduta', 'Scaduta', 'Scaduta'])
  })

  it('refused by QNET2 and record changed: not written, without a code on the screen', () => {
    const { rerender } = render(<AiPreviewBody view={view} preview={preview({ state: 'rejected', outcome: 'rejected' })} />)
    expect(labels()[0]).toContain('Non scritta')

    rerender(<AiPreviewBody view={view} preview={preview({ state: 'stale', outcome: 'stale' })} />)
    expect(sections()[0]).toHaveTextContent('Il record è cambiato dopo l\'anteprima.')
  })

  it('a group stopped by a restriction: no action written, the fixed sentence on each', () => {
    render(<AiPreviewBody view={view} preview={preview({ state: 'restricted', outcome: 'restricted' })} />)
    expect(labels()).toHaveLength(3)
    for (const section of sections()) {
      expect(section).toHaveTextContent('Non scritta')
      expect(section).toHaveTextContent('Assistente AI: operatività limitata. Per questa azione usa le pagine di QNET2.')
    }
  })

  it('in English', async () => {
    await i18n.changeLanguage('en')
    render(<AiPreviewBody view={view} preview={preview({ state: 'confirmed', outcome: 'succeeded' })} />)
    expect(labels()).toEqual(['Written', 'Written', 'Written'])
    expect(sections()[0]).toHaveTextContent('Action 1 of 3: Creare una categoria')
    await i18n.changeLanguage('it')
  })
})
