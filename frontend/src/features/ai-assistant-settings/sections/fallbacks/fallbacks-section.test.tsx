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

vi.mock('@/features/ai-assistant-settings/catalog/catalog-api', () => ({
  useOpenRouterCatalog: () => ({ data: { models: [two], families: [] }, isLoading: false, isError: false }),
}))
vi.mock('@/features/ai-assistant-settings/catalog/service-catalog-view', () => ({
  ServiceCatalogView: ({ service, selectedModelId, onSelectModel }: { service: string; selectedModelId: string | null; onSelectModel: (m: ModelDescriptor) => void }) => (
    <button type="button" onClick={() => onSelectModel({ ...unknownReserve('acme/three'), name: 'Three', family: 'Acme' })}>
      {`view ${service} main ${selectedModelId}`}
    </button>
  ),
}))

function settings(reserves: string[]): AiAssistantSettings {
  return {
    sections: {
      general: { enabled: true, spend_cap_person_usd: null, spend_cap_total_usd: null },
      service: { openrouter_key_present: true },
      model: { model_id: 'acme/main' },
      fallbacks: { reserves },
      reasoning: { reasoning_effort: null },
      provider: {},
      routing: { zdr: true, data_collection: 'deny', require_parameters: true, sort: 'throughput' },
      instructions: { instructions: '', instructions_max_chars: 8000 },
      empty_screen: {},
      writes: {},
      advanced: {},
    },
    updated_at: null,
    updated_by: null,
  } as unknown as AiAssistantSettings
}

function renderSection(reserves: string[]) {
  fetchSettingsMock.mockResolvedValue(settings(reserves))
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
})
