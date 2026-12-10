import { QueryClient, QueryClientProvider } from '@tanstack/react-query'
import { fireEvent, render, screen, waitFor } from '@testing-library/react'
import { AxiosError, type AxiosResponse } from 'axios'
import { beforeAll, beforeEach, describe, expect, it, vi } from 'vitest'
import i18n from '@/i18n'
import { aiAssistantWrites as writesEn } from '@/i18n/locales/en-ai-assistant-writes'
import { aiAssistantWrites as writesIt } from '@/i18n/locales/it-ai-assistant-writes'
import type { WritePolicy } from '@/features/ai-assistant-writes/write-policy-form'

const updateSectionMock = vi.fn()
vi.mock('@/features/ai-assistant-settings/api', () => ({
  updateAiAssistantSettingsSection: (section: string, payload: unknown) => updateSectionMock(section, payload),
}))
vi.mock('sonner', () => ({ toast: { success: vi.fn(), error: vi.fn() } }))

import { WritesSection } from '@/features/ai-assistant-settings/sections/writes/writes-section'

const POLICY: WritePolicy = {
  soglia: { creazione: 10, modifica: 10, eliminazione: 10 },
  finestra_ms: 300000,
  gruppo_massimo: 50,
  limite_ora: { creazione: 100, modifica: 100, eliminazione: 10 },
  limite_giorno: { creazione: 300, modifica: 300, eliminazione: 30 },
}

beforeAll(() => {
  i18n.addResourceBundle('it', 'aiAssistantWrites', writesIt, true, true)
  i18n.addResourceBundle('en', 'aiAssistantWrites', writesEn, true, true)
})
beforeEach(() => {
  updateSectionMock.mockReset()
})

function view(ceilings: WritePolicy | null = POLICY, policy: WritePolicy = POLICY) {
  return { policy, ceilings, ceilings_reason: ceilings ? null : 'unreachable' }
}

function setup(ceilings: WritePolicy | null = POLICY) {
  const queryClient = new QueryClient({ defaultOptions: { queries: { retry: false }, mutations: { retry: false } } })
  const wrapper = ({ children }: { children: React.ReactNode }) => <QueryClientProvider client={queryClient}>{children}</QueryClientProvider>
  return render(<WritesSection data={view(ceilings)} />, { wrapper })
}

function refusal(reason: 'invalid' | 'above_ceiling'): AxiosError {
  const response = { status: 422, data: { success: false, message: 'x', errors: { [reason]: ['x'] } } } as AxiosResponse
  return new AxiosError('x', 'ERR_BAD_REQUEST', undefined, undefined, response)
}

describe('WritesSection', () => {
  it('saves the policy of the form on its own section', async () => {
    updateSectionMock.mockResolvedValue({ sections: { writes: { policy: POLICY, ceilings: POLICY, ceilings_reason: null } } })
    setup()

    fireEvent.change(screen.getByRole('spinbutton', { name: /^Azioni massime in una sola conferma/ }), { target: { value: '20' } })
    fireEvent.click(screen.getByRole('button', { name: 'Salva' }))

    await waitFor(() => expect(updateSectionMock).toHaveBeenCalledWith('writes', { ...POLICY, gruppo_massimo: 20 }))
  })

  it.each([
    ['above_ceiling', 'Un valore supera il massimo del connettore: abbassalo.'],
    ['invalid', 'Valori non validi: controlla gli intervalli indicati.'],
  ] as const)('shows the fixed text of a %s refusal of the server', async (reason, text) => {
    updateSectionMock.mockImplementation(async () => {
      throw refusal(reason)
    })
    setup(null)

    fireEvent.click(screen.getByRole('button', { name: 'Salva' }))

    expect(await screen.findByRole('alert')).toHaveTextContent(text)
  })

  it('shows the policy the server answers after another save, instead of sending the old values back', async () => {
    updateSectionMock.mockResolvedValue({ sections: { writes: view() } })
    const { rerender } = setup()

    rerender(<WritesSection data={view(POLICY, { ...POLICY, gruppo_massimo: 7 })} />)
    fireEvent.click(screen.getByRole('button', { name: 'Salva' }))

    await waitFor(() => expect(updateSectionMock).toHaveBeenCalledWith('writes', { ...POLICY, gruppo_massimo: 7 }))
  })

  it('keeps a threshold written and not saved when another save brings the policy back with other ceilings', () => {
    const { rerender } = setup()
    const group = () => screen.getByRole('spinbutton', { name: /^Azioni massime in una sola conferma/ })

    fireEvent.change(group(), { target: { value: '7' } })
    rerender(<WritesSection data={view(null)} />)

    expect(group()).toHaveValue(7)
  })

  it('locks the fields while the save is in progress', async () => {
    updateSectionMock.mockReturnValue(new Promise(() => {}))
    setup()

    fireEvent.click(screen.getByRole('button', { name: 'Salva' }))

    await waitFor(() => expect(screen.getByRole('spinbutton', { name: /^Azioni massime in una sola conferma/ })).toBeDisabled())
  })

  it('tells the real minimum of the fields that cannot be zero', () => {
    setup()

    expect(screen.getByRole('spinbutton', { name: /^Azioni massime in una sola conferma/ })).toHaveAttribute('min', '1')
    expect(screen.getByRole('spinbutton', { name: /^Minuti su cui contare/ })).toHaveAttribute('min', '1')
    expect(screen.getByRole('spinbutton', { name: /^Senza conferma.*Creazioni/ })).toHaveAttribute('min', '0')
  })
})
