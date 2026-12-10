import { beforeEach, describe, expect, it, vi } from 'vitest'
import type { ReactNode } from 'react'
import { AxiosError } from 'axios'
import { fireEvent, render, screen, waitFor } from '@testing-library/react'
import { QueryClient, QueryClientProvider } from '@tanstack/react-query'
import i18n from '@/i18n'
import type { ModelDescriptor } from '@/features/ai-assistant-settings/contracts'
import type { AiAssistantSettings } from '@/features/ai-assistant-settings/types'
import { FallbacksSection } from '@/features/ai-assistant-settings/sections/fallbacks/fallbacks-section'
import { unknownReserve } from '@/features/ai-assistant-settings/sections/fallbacks/reserve-descriptors'

/** Ticket 19: the reserves section saves the list through the settings API and mounts the catalog view of the service. */

const fetchSettingsMock = vi.fn()
const updateSectionMock = vi.fn()

vi.mock('@/features/ai-assistant-settings/api', () => ({
  fetchAiAssistantSettings: () => fetchSettingsMock(),
  updateAiAssistantSettingsSection: (section: string, payload: unknown) => updateSectionMock(section, payload),
  fetchAiModels: vi.fn(),
  fetchAiModelProviders: vi.fn(),
}))

const two: ModelDescriptor = { ...unknownReserve('acme/two'), name: 'Two', family: 'Acme' }

const haiku: ModelDescriptor = { ...unknownReserve('claude-haiku-4-5'), name: 'Haiku 4.5', family: 'Haiku' }

vi.mock('@/features/ai-assistant-settings/catalog/catalog-api', () => ({
  useServiceCatalog: (service: string) => ({ data: { models: [service === 'anthropic' ? haiku : two], families: [] }, isLoading: false, isError: false }),
}))
vi.mock('@/features/ai-assistant-settings/catalog/service-catalog-view', () => ({
  ServiceCatalogView: ({ service, selectedModelId, onSelectModel }: { service: string; selectedModelId: string | null; onSelectModel: (m: ModelDescriptor) => void }) => (
    <>
      <button type="button" onClick={() => onSelectModel({ ...unknownReserve('acme/three'), name: 'Three', family: 'Acme' })}>
        {`view ${service} main ${selectedModelId}`}
      </button>
      <button type="button" onClick={() => onSelectModel({ ...unknownReserve('acme/main'), name: 'Main', family: 'Acme' })}>
        pick the main model
      </button>
      <button type="button" onClick={() => onSelectModel({ ...unknownReserve('acme/two'), name: 'Two', family: 'Acme' })}>
        pick the first reserve
      </button>
    </>
  ),
}))

function settings(reserves: string[], service = 'openrouter'): AiAssistantSettings {
  return {
    sections: {
      general: { enabled: true, spend_cap_person_usd: null, spend_cap_total_usd: null },
      service: { service },
      model: { model_id: 'acme/main' },
      fallbacks: { reserves },
      reasoning: { reasoning_effort: null },
      provider: {},
      routing: { zdr: true, data_collection: 'deny', require_parameters: true },
      instructions: { instructions: '', instructions_max_chars: 8000 },
      empty_screen: {},
      writes: {},
      advanced: {},
    },
    updated_at: null,
    updated_by: null,
  } as unknown as AiAssistantSettings
}

function renderSection(reserves: string[], service = 'openrouter') {
  fetchSettingsMock.mockResolvedValue(settings(reserves, service))
  const client = new QueryClient({ defaultOptions: { queries: { retry: false } } })
  const wrapper = ({ children }: { children: ReactNode }) => <QueryClientProvider client={client}>{children}</QueryClientProvider>

  return render(<FallbacksSection data={{ reserves }} />, { wrapper })
}

function unprocessable(errors: Record<string, string[]>) {
  return new AxiosError('refused', 'ERR_BAD_REQUEST', undefined, undefined, {
    status: 422,
    data: { errors },
    statusText: '',
    headers: {},
    config: {} as never,
  })
}

describe('FallbacksSection', () => {
  beforeEach(async () => {
    vi.clearAllMocks()
    await i18n.changeLanguage('it')
  })

  it('lists the saved reserves by name', () => {
    renderSection(['acme/two'])

    expect(screen.getByText('Acme Two')).toBeTruthy()
    expect(screen.getByText('1 di 4')).toBeTruthy()
  })

  it('names the saved reserves from the catalog of the active service, not from OpenRouter', async () => {
    renderSection(['claude-haiku-4-5', 'acme/two'], 'anthropic')

    expect(await screen.findByText('Haiku Haiku 4.5')).toBeTruthy()
    expect(screen.queryByText('Acme Two')).toBeNull()
  })

  it('adds the model picked from the catalog view and saves the list in order', async () => {
    updateSectionMock.mockResolvedValue(settings(['acme/two', 'acme/three']))
    renderSection(['acme/two'])

    fireEvent.click(screen.getByRole('button', { name: 'Aggiungi una riserva' }))
    fireEvent.click(await screen.findByRole('button', { name: 'view openrouter main acme/main' }))
    fireEvent.click(screen.getByRole('button', { name: 'Salva' }))

    await waitFor(() => expect(updateSectionMock).toHaveBeenCalledWith('fallbacks', { reserves: ['acme/two', 'acme/three'] }))
  })

  it('shows the refusal of the server next to the reserve it is about', async () => {
    updateSectionMock.mockRejectedValue(unprocessable({ 'reserves.1': ['Questo modello è già nell\'elenco delle riserve.'] }))
    renderSection(['acme/two', 'acme/three'])

    fireEvent.click(screen.getByRole('button', { name: 'Salva' }))

    const rows = await screen.findAllByRole('listitem')
    await waitFor(() => expect(rows[1].textContent).toContain('già nell\'elenco'))
    expect(rows[0].textContent).not.toContain('già nell\'elenco')
  })

  it('shows the reserves the server answers after the service changed, when the list is untouched', async () => {
    const { rerender } = renderSection(['acme/two', 'acme/three', 'acme/four', 'acme/five'])
    expect(screen.getByText('4 di 4')).toBeTruthy()

    rerender(<FallbacksSection data={{ reserves: [] }} />)

    expect(screen.getByText('0 di 4')).toBeTruthy()
    expect(screen.getByRole('button', { name: 'Aggiungi una riserva' })).toBeEnabled()
  })

  it('locks the catalog picker while the save is in progress', async () => {
    updateSectionMock.mockReturnValue(new Promise(() => {}))
    renderSection(['acme/two'])
    fireEvent.click(screen.getByRole('button', { name: 'Aggiungi una riserva' }))
    const pick = await screen.findByRole('button', { name: 'pick the main model' })

    fireEvent.click(screen.getByRole('button', { name: 'Salva' }))

    await waitFor(() => expect(pick).toBeDisabled())
  })

  it('refuses the main model and a reserve already in the list, saying why, and keeps the picker open', async () => {
    renderSection(['acme/two'])
    fireEvent.click(screen.getByRole('button', { name: 'Aggiungi una riserva' }))

    await screen.findByRole('button', { name: 'view openrouter main acme/main' })
    fireEvent.click(screen.getByRole('button', { name: 'pick the main model' }))
    expect(screen.getByRole('alert')).toHaveTextContent('modello principale')
    expect(screen.getByText('1 di 4')).toBeTruthy()

    fireEvent.click(screen.getByRole('button', { name: 'pick the first reserve' }))
    expect(screen.getByRole('alert')).toHaveTextContent('già')
    expect(screen.getByText('1 di 4')).toBeTruthy()
    expect(screen.getByRole('button', { name: 'pick the main model' })).toBeTruthy()
  })
})
