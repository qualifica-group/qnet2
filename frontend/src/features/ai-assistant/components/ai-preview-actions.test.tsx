import { render, screen, within } from '@testing-library/react'
import { beforeAll, describe, expect, it } from 'vitest'
import i18n from '@/i18n'
import { aiAssistantWrites as writesIt } from '@/i18n/locales/it-ai-assistant-writes'
import { aiAssistantWrites as writesEn } from '@/i18n/locales/en-ai-assistant-writes'
import { AiPreviewActions } from '@/features/ai-assistant/components/ai-preview-actions'
import type { AiPreviewAction } from '@/features/ai-assistant/types'

// The test registers the namespace itself, so it does not depend on the order of the app bootstrap.
beforeAll(() => {
  i18n.addResourceBundle('it', 'aiAssistantWrites', writesIt, true, true)
  i18n.addResourceBundle('en', 'aiAssistantWrites', writesEn, true, true)
})

const actions: AiPreviewAction[] = [
  { number: 1, state: 'sent', code: null },
  { number: 2, state: 'sent', code: null },
  { number: 3, state: 'not_sent', code: 'limite_orario' },
  { number: 4, state: 'not_sent', code: 'limite_giornaliero' },
  { number: 5, state: 'uncertain', code: 'esito_incerto' },
  { number: 6, state: 'not_sent', code: 'codice_che_il_modello_ha_scritto <b>x</b>' },
]

describe('AiPreviewActions', () => {
  it('lists every action with sent, not sent or unknown, and the fixed reason', () => {
    render(<AiPreviewActions actions={actions} />)

    const items = within(screen.getByRole('list', { name: 'Azioni del gruppo' })).getAllByRole('listitem')
    expect(items).toHaveLength(6)
    expect(items[0]).toHaveTextContent('Azione 1')
    expect(items[0]).toHaveTextContent('Partita')
    expect(items[2]).toHaveTextContent('Non partita')
    expect(items[2]).toHaveTextContent('Limite orario di scritture raggiunto: riprova più tardi.')
    expect(items[3]).toHaveTextContent('Limite giornaliero di scritture raggiunto: riprova domani.')
    expect(items[4]).toHaveTextContent('Esito incerto')
    expect(screen.getByRole('status')).toHaveTextContent('2 partite su 6.')
  })

  it('shows the fixed text of a limit that does not allow the write, not the generic one', () => {
    render(<AiPreviewActions actions={[{ number: 1, state: 'not_sent', code: 'limite_non_ammette' }]} />)

    expect(screen.getByText("Il limite di scritture impostato non permette questa scrittura: va cambiato dalle impostazioni dell'assistente.")).toBeInTheDocument()
  })

  it('never shows an unknown code, only the generic fixed text', () => {
    const { container } = render(<AiPreviewActions actions={actions} />)

    expect(container).not.toHaveTextContent('codice_che_il_modello')
    expect(container.querySelector('b')).toBeNull()
    expect(screen.getAllByText('Non è stata scritta: QNET2 ha rifiutato l\'azione.')).toHaveLength(1)
  })

  it('warns about unknown outcomes only when there are some', () => {
    const { rerender } = render(<AiPreviewActions actions={actions} />)
    expect(screen.getByText('Verifica le azioni con esito incerto prima di riprovare.')).toBeInTheDocument()

    rerender(<AiPreviewActions actions={actions.slice(0, 3)} />)
    expect(screen.queryByText(/esito incerto prima/)).not.toBeInTheDocument()
  })

  it('renders nothing for an empty list', () => {
    const { container } = render(<AiPreviewActions actions={[]} />)
    expect(container).toBeEmptyDOMElement()
  })
})
