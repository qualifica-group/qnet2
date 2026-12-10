import { fireEvent, render, screen, waitFor, within } from '@testing-library/react'
import { beforeAll, describe, expect, it, vi } from 'vitest'
import i18n from '@/i18n'
import { aiAssistantWrites as writesIt } from '@/i18n/locales/it-ai-assistant-writes'
import { aiAssistantWrites as writesEn } from '@/i18n/locales/en-ai-assistant-writes'
import { WritePolicySection } from '@/features/ai-assistant-writes/write-policy-section'
import type { WritePolicy, WritePolicyView } from '@/features/ai-assistant-writes/write-policy-form'

// The test registers the namespace itself, so it does not depend on the order of the app bootstrap.
beforeAll(() => {
  i18n.addResourceBundle('it', 'aiAssistantWrites', writesIt, true, true)
  i18n.addResourceBundle('en', 'aiAssistantWrites', writesEn, true, true)
})

const POLICY: WritePolicy = {
  soglia: { creazione: 10, modifica: 10, eliminazione: 10 },
  finestra_ms: 300000,
  gruppo_massimo: 50,
  limite_ora: { creazione: 100, modifica: 100, eliminazione: 10 },
  limite_giorno: { creazione: 300, modifica: 300, eliminazione: 30 },
}
const VIEW: WritePolicyView = { policy: POLICY, ceilings: POLICY, ceilings_reason: null }

function setup(view: WritePolicyView = VIEW, saveError: 'invalid' | 'above_ceiling' | 'generic' | null = null) {
  const onSave = vi.fn()
  render(<WritePolicySection view={view} isSaving={false} saveError={saveError} onSave={onSave} />)
  return onSave
}

describe('WritePolicySection', () => {
  it('shows every value with the ceiling of the connector next to it', () => {
    setup()

    expect(screen.getByRole('spinbutton', { name: /^Minuti su cui contare/ })).toHaveValue(5)
    expect(screen.getByRole('spinbutton', { name: /^Azioni massime in una sola conferma/ })).toHaveValue(50)
    expect(screen.getByRole('spinbutton', { name: /^Nell'ultima ora: Eliminazioni/ })).toHaveValue(10)
    expect(screen.getAllByText('massimo 10')).toHaveLength(4)
    expect(screen.getAllByText('massimo 300')).toHaveLength(2)
  })

  it('tells one note under the window and the largest group: the range up to the ceiling when it is known', () => {
    setup({ policy: POLICY, ceilings: { ...POLICY, finestra_ms: 300000 }, ceilings_reason: null })

    expect(screen.getByText('ammesso da 1 a 5')).toBeInTheDocument()
    expect(screen.getByText('ammesso da 1 a 50')).toBeInTheDocument()
    expect(screen.queryByText('ammesso da 1 a 60')).not.toBeInTheDocument()
    expect(screen.queryByText('massimo 5')).not.toBeInTheDocument()
    expect(screen.queryByText('massimo 50')).not.toBeInTheDocument()
  })

  it('keeps the notes of the contract when the ceilings are unknown', () => {
    setup({ policy: POLICY, ceilings: null, ceilings_reason: 'unreachable' })

    expect(screen.getByText('ammesso da 1 a 60')).toBeInTheDocument()
    expect(screen.getByText('minimo 1')).toBeInTheDocument()
  })

  it('splits the section in two boxes, each kind of action written once per box', () => {
    setup()

    const confirm = screen.getByRole('group', { name: 'Quando chiedere conferma' })
    const block = screen.getByRole('group', { name: 'Blocco di sicurezza' })
    for (const box of [confirm, block]) {
      for (const kind of ['Creazioni', 'Modifiche', 'Eliminazioni']) {
        expect(within(box).getAllByText(kind, { selector: ':not(label)' })).toHaveLength(1)
      }
    }
    expect(within(confirm).getByText(/contati su 5 minuti per ogni persona/)).toBeInTheDocument()
    expect(within(block).getByText(/nemmeno con «Conferma»/)).toBeInTheDocument()
    expect(within(block).getAllByRole('spinbutton')).toHaveLength(6)
    expect(within(confirm).getAllByRole('spinbutton')).toHaveLength(5)
  })

  it('follows the minutes written in the field, and stays readable when it is empty or not valid', () => {
    setup()
    const minutes = screen.getByRole('spinbutton', { name: /^Minuti su cui contare/ })

    fireEvent.change(minutes, { target: { value: '12' } })
    expect(screen.getByText(/contati su 12 minuti per ogni persona/)).toBeInTheDocument()
    fireEvent.change(minutes, { target: { value: '' } })
    expect(screen.getByText(/contati sui minuti indicati sotto per ogni persona/)).toBeInTheDocument()
    fireEvent.change(minutes, { target: { value: 'abc' } })
    expect(screen.getByText(/contati sui minuti indicati sotto per ogni persona/)).toBeInTheDocument()
    for (const value of ['0.5', '1e2', '61', '0']) {
      fireEvent.change(minutes, { target: { value } })
      expect(screen.getByText(/contati sui minuti indicati sotto per ogni persona/)).toBeInTheDocument()
    }
    fireEvent.change(minutes, { target: { value: '1' } })
    expect(screen.getByText(/contati su 1 minuto per ogni persona/)).toBeInTheDocument()
  })

  it('refuses a value above the ceiling with a fixed text on the field, wired as an accessible error, and sends nothing', async () => {
    const onSave = setup()

    fireEvent.change(screen.getByRole('spinbutton', { name: /^Azioni massime in una sola conferma/ }), { target: { value: '51' } })
    fireEvent.click(screen.getByRole('button', { name: 'Salva' }))

    const group = screen.getByRole('spinbutton', { name: /^Azioni massime in una sola conferma/ })
    const alert = await screen.findByRole('alert')
    expect(alert).toHaveTextContent('Un valore supera il massimo del connettore: abbassalo.')
    expect(group).toHaveAttribute('aria-invalid', 'true')
    expect(group.getAttribute('aria-describedby')).toContain(alert.id)
    expect(onSave).not.toHaveBeenCalled()
  })

  it('shows the error of every wrong field, not only the first', async () => {
    setup()

    fireEvent.change(screen.getByRole('spinbutton', { name: /^Azioni massime in una sola conferma/ }), { target: { value: '51' } })
    fireEvent.change(screen.getByRole('spinbutton', { name: /^Minuti su cui contare/ }), { target: { value: 'abc' } })
    fireEvent.click(screen.getByRole('button', { name: 'Salva' }))

    expect(await screen.findAllByRole('alert')).toHaveLength(2)
  })

  it('sends the contract object, with the window in milliseconds, when the values are valid', async () => {
    const onSave = setup()

    fireEvent.change(screen.getByRole('spinbutton', { name: /^Minuti su cui contare/ }), { target: { value: '2' } })
    fireEvent.change(screen.getByRole('spinbutton', { name: /^Senza conferma: Creazioni/ }), { target: { value: '0' } })
    fireEvent.click(screen.getByRole('button', { name: 'Salva' }))

    await waitFor(() =>
      expect(onSave).toHaveBeenCalledWith({
        ...POLICY,
        finestra_ms: 120000,
        soglia: { ...POLICY.soglia, creazione: 0 },
      }),
    )
  })

  it('says the ceilings are unknown, with the fixed reason, and still lets the person save', async () => {
    const onSave = setup({ policy: POLICY, ceilings: null, ceilings_reason: 'unreachable' })

    expect(screen.getByText(/Il connettore non risponde: i massimi non sono noti\./)).toBeInTheDocument()
    expect(screen.queryByText(/^massimo /)).not.toBeInTheDocument()
    fireEvent.click(screen.getByRole('button', { name: 'Salva' }))
    await waitFor(() => expect(onSave).toHaveBeenCalledWith(POLICY))
  })

  it('never shows an unexpected reason text, only the fixed generic one', () => {
    setup({ policy: POLICY, ceilings: null, ceilings_reason: '<b>boom</b> secret' })
    expect(screen.queryByText(/boom/)).not.toBeInTheDocument()
    expect(screen.getByText(/Il connettore non risponde: i massimi non sono noti\./)).toBeInTheDocument()
  })

  it('shows the fixed text of a refusal of the server', () => {
    setup(VIEW, 'above_ceiling')
    expect(screen.getByRole('alert')).toHaveTextContent('Un valore supera il massimo del connettore: abbassalo.')
  })
})
