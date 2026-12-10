import { beforeEach, describe, expect, it, vi } from 'vitest'
import type { ReactNode } from 'react'
import { fireEvent, render, screen, waitFor, within } from '@testing-library/react'
import { MemoryRouter, Route, Routes } from 'react-router-dom'
import { QueryClient, QueryClientProvider } from '@tanstack/react-query'
import i18n from '@/i18n'
import { aiAssistantInstructions as itInstructions } from '@/i18n/locales/it-ai-assistant-instructions'
import { aiAssistantInstructions as enInstructions } from '@/i18n/locales/en-ai-assistant-instructions'
import { MigrationRouteGuard } from '@/features/migrations/migration-route-guard'
import AiAssistantSettingsPage from '@/features/ai-assistant-settings/ai-assistant-settings-page'
import type { AiAssistantSettings, AiModelsPage } from '@/features/ai-assistant-settings/types'

/** Spec 0433: the super-admin page. The API module is mocked: the browser never reaches OpenRouter. */

// The namespace of the instructions editor is registered here until the registration of the texts wires it (phase B).
i18n.addResourceBundle('it', 'aiAssistantInstructions', itInstructions, true, true)
i18n.addResourceBundle('en', 'aiAssistantInstructions', enInstructions, true, true)

const fetchSettingsMock = vi.fn()
const updateSectionMock = vi.fn()
const fetchModelsMock = vi.fn()
const fetchProvidersMock = vi.fn()
const hasRoleMock = vi.fn()

vi.mock('@/features/ai-assistant-settings/api', () => ({
  fetchAiAssistantSettings: () => fetchSettingsMock(),
  updateAiAssistantSettingsSection: (section: string, payload: unknown) => updateSectionMock(section, payload),
  fetchAiModels: (search: string, limit: number) => fetchModelsMock(search, limit),
  fetchAiModelProviders: (modelId: string) => fetchProvidersMock(modelId),
}))
vi.mock('@/routes/breadcrumbs', () => ({ AppBreadcrumbs: () => null }))
vi.mock('@/features/auth/use-abilities', () => ({
  useAbilities: () => ({ can: () => false, hasRole: (role: string) => hasRoleMock(role), roles: [], isLoading: false }),
}))

const SECRET = 'sk-or-must-never-appear'

// REQUIREMENT CHANGED (ticket 03): the settings come as sections and each section saves itself with its own button.
const settings: AiAssistantSettings = {
  sections: {
    general: { enabled: true, spend_cap_person_usd: null, spend_cap_total_usd: '120.00' },
    service: {
      service: 'openrouter',
      credentials: {
        openrouter: { present: true, last_four: '0000', updated_at: null, updated_by: null },
        anthropic: { present: false, last_four: null, updated_at: null, updated_by: null },
        openai: { present: false, last_four: null, updated_at: null, updated_by: null },
      },
      key_error: null,
      direct_prices: [],
    },
    model: { model_id: 'deepseek/deepseek-v4-flash-0731' },
    fallbacks: {},
    reasoning: {},
    provider: {},
    routing: { zdr: true, data_collection: 'deny', require_parameters: true, sort: 'throughput' },
    instructions: { instruction_sections: { role: 'Aiuta.', format: 'Tabelle brevi.' }, instructions_max_chars: 8000 },
    empty_screen: {
      it: { text: 'Chiedimi i dati', suggestions: ['Leggi A', 'Scrivi B', 'Guida C'] },
      en: { text: 'Ask me for data', suggestions: ['Read A', 'Write B', 'Guide C'] },
    },
    writes: {},
    advanced: {},
  },
  updated_at: null,
  updated_by: null,
}

const models: AiModelsPage = {
  items: [
    {
      id: 'acme/text-pro',
      name: 'Acme Text Pro',
      context_length: 131072,
      pricing: { prompt: '0.14', completion: '0.28', input_cache_read: null, request: null },
      selected: false,
    },
    {
      id: 'deepseek/deepseek-v4-flash-0731',
      name: 'DeepSeek V4 Flash',
      context_length: 1048576,
      pricing: { prompt: '0.07', completion: '0.14', input_cache_read: '0.014', request: null },
      selected: true,
    },
  ],
  pagination: { total: 2, offset: 0, limit: 25 },
}

function wrapper({ children }: { children: ReactNode }) {
  const client = new QueryClient({ defaultOptions: { queries: { retry: false } } })
  return (
    <QueryClientProvider client={client}>
      <MemoryRouter initialEntries={['/dev/ai-assistant-settings']}>
        <Routes>
          <Route element={<MigrationRouteGuard />}>
            <Route path="/dev/ai-assistant-settings" element={children} />
          </Route>
          <Route path="/dashboard" element={<p>dashboard</p>} />
        </Routes>
      </MemoryRouter>
    </QueryClientProvider>
  )
}

describe('AiAssistantSettingsPage', () => {
  beforeEach(async () => {
    await i18n.changeLanguage('en')
    vi.clearAllMocks()
    hasRoleMock.mockReturnValue(true)
    fetchSettingsMock.mockResolvedValue(settings)
    fetchModelsMock.mockResolvedValue(models)
    fetchProvidersMock.mockResolvedValue([
      {
        name: 'Fast',
        tag: 'fast',
        zdr: true,
        uptime_pct: 99.5,
        throughput_tps: 193.5,
        latency_ms: null,
        pricing: { prompt: '0.07', completion: '0.14', input_cache_read: '0.014' },
      },
    ])
    updateSectionMock.mockImplementation(async (section: keyof AiAssistantSettings['sections'], payload: object) => ({
      ...settings,
      sections: { ...settings.sections, [section]: { ...settings.sections[section], ...payload } },
    }))
  })

  it('redirects a user without the super-admin role and calls no endpoint', async () => {
    hasRoleMock.mockReturnValue(false)

    render(<AiAssistantSettingsPage />, { wrapper })

    expect(await screen.findByText('dashboard')).toBeInTheDocument()
    expect(fetchSettingsMock).not.toHaveBeenCalled()
  })

  it('shows the settings, the keys never, the models with prices and the providers', async () => {
    const { container } = render(<AiAssistantSettingsPage />, { wrapper })

    expect(await screen.findByText('Service and keys')).toBeInTheDocument()
    expect(await screen.findByText('Acme Text Pro')).toBeInTheDocument()
    expect(screen.getAllByText(/\$0\.14/).length).toBeGreaterThan(0)
    expect(await screen.findByText('Fast')).toBeInTheDocument()
    expect(screen.getByText('193.5 tokens/s')).toBeInTheDocument()
    expect(screen.getByRole('textbox', { name: enInstructions.sections.role })).toHaveValue('Aiuta.')
    expect(screen.getByRole('textbox', { name: enInstructions.sections.format })).toHaveValue('Tabelle brevi.')
    expect(container.textContent).not.toContain(SECRET)
  })

  it('saves the model section alone, with only its own field', async () => {
    render(<AiAssistantSettingsPage />, { wrapper })
    fireEvent.click(await screen.findByRole('radio', { name: /Acme Text Pro/ }))
    fireEvent.click(within(screen.getByRole('region', { name: 'Model' })).getByRole('button', { name: 'Save' }))

    await waitFor(() => expect(updateSectionMock).toHaveBeenCalledTimes(1))
    expect(updateSectionMock).toHaveBeenCalledWith('model', { model_id: 'acme/text-pro' })
  })

  it('saves only the changed instruction section and the caps, empty caps sent as null', async () => {
    render(<AiAssistantSettingsPage />, { wrapper })
    await screen.findByText('Acme Text Pro')
    fireEvent.change(screen.getByRole('textbox', { name: enInstructions.sections.role }), { target: { value: 'Breve.' } })

    fireEvent.click(within(screen.getByRole('region', { name: enInstructions.title })).getByRole('button', { name: enInstructions.save }))
    fireEvent.click(within(screen.getByRole('region', { name: 'General' })).getByRole('button', { name: 'Save' }))

    await waitFor(() => expect(updateSectionMock).toHaveBeenCalledTimes(2))
    expect(updateSectionMock).toHaveBeenCalledWith('instructions', { instruction_sections: { role: 'Breve.' } })
    expect(updateSectionMock).toHaveBeenCalledWith('general', {
      enabled: true,
      spend_cap_person_usd: null,
      spend_cap_total_usd: '120.00',
    })
  })

  it('saves the routing section with its four values', async () => {
    render(<AiAssistantSettingsPage />, { wrapper })
    await screen.findByText('Acme Text Pro')

    fireEvent.click(within(screen.getByRole('region', { name: 'Routing' })).getByRole('button', { name: 'Save' }))

    await waitFor(() => expect(updateSectionMock).toHaveBeenCalledWith('routing', settings.sections.routing))
  })

  it('restores one instruction section by its own key', async () => {
    render(<AiAssistantSettingsPage />, { wrapper })
    await screen.findByText('Acme Text Pro')

    fireEvent.click(screen.getAllByRole('button', { name: enInstructions.restoreSection })[0])

    await waitFor(() => expect(updateSectionMock).toHaveBeenCalledWith('instructions', { reset_instruction_sections: ['role'] }))
  })

  it('blocks a save with an instruction section over the limit and sends nothing', async () => {
    fetchSettingsMock.mockResolvedValue({
      ...settings,
      sections: { ...settings.sections, instructions: { instruction_sections: { role: 'Aiuta.' }, instructions_max_chars: 5 } },
    })
    render(<AiAssistantSettingsPage />, { wrapper })
    await screen.findByText('Acme Text Pro')

    fireEvent.change(screen.getByRole('textbox', { name: enInstructions.sections.role }), { target: { value: 'Aiuta molto.' } })

    expect(screen.getByRole('button', { name: enInstructions.save })).toBeDisabled()
    expect(updateSectionMock).not.toHaveBeenCalled()
  })

  it('shows only the cards of the sections already built, not the placeholders', async () => {
    render(<AiAssistantSettingsPage />, { wrapper })
    await screen.findByText('Acme Text Pro')

    expect(screen.getAllByRole('region')).toHaveLength(6)
    expect(screen.getByText('Service and keys')).toBeInTheDocument()
    expect(screen.getByRole('region', { name: 'Empty screen' })).toBeInTheDocument()
  })

  it('tells the model list is unavailable without hiding the rest of the page', async () => {
    fetchModelsMock.mockRejectedValue(new Error('503'))

    render(<AiAssistantSettingsPage />, { wrapper })

    expect(await screen.findByText('The model list is not available. Try again later.')).toBeInTheDocument()
    expect(within(screen.getByRole('region', { name: 'Routing' })).getByRole('button', { name: 'Save' })).toBeInTheDocument()
  })
})
