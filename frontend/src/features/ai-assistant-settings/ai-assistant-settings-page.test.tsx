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
import type { ModelDescriptor } from '@/features/ai-assistant-settings/contracts'
import type { AiAssistantSettings } from '@/features/ai-assistant-settings/types'

/** Spec 0433: the super-admin page. The API module is mocked: the browser never reaches OpenRouter. */

i18n.addResourceBundle('it', 'aiAssistantInstructions', itInstructions, true, true)
i18n.addResourceBundle('en', 'aiAssistantInstructions', enInstructions, true, true)

const ACME_TEXT_PRO = {
  id: 'acme/text-pro',
  name: 'Text Pro',
  family: 'Acme',
  reasoning_levels: [],
  reasoning_default: null,
  reasoning_required: false,
} as unknown as ModelDescriptor

const fetchSettingsMock = vi.fn()
const updateSectionMock = vi.fn()
const hasRoleMock = vi.fn()
const fetchProvidersMock = vi.fn()

vi.mock('@/features/ai-assistant-settings/api', () => ({
  fetchAiAssistantSettings: () => fetchSettingsMock(),
  updateAiAssistantSettingsSection: (section: string, payload: unknown) => updateSectionMock(section, payload),
  fetchProviderCatalog: () => fetchProvidersMock(),
}))
/** The catalog views have their own tests: here only what the chain section hands them and takes back. */
vi.mock('@/features/ai-assistant-settings/catalog/service-catalog-view', () => ({
  ServiceCatalogView: (props: {
    service: string
    selectedModelId: string | null
    onSelectModel: (model: ModelDescriptor) => void
  }) => (
    <div>
      <p>{`catalog of ${props.service}, chosen ${props.selectedModelId}`}</p>
      <button type="button" onClick={() => props.onSelectModel(ACME_TEXT_PRO)}>
        Acme Text Pro
      </button>
    </div>
  ),
}))
// The grid has its own test (it needs AG Grid and the UI scale).
vi.mock('@/features/ai-assistant-settings/provider-grid', () => ({ ProviderGrid: () => null }))
vi.mock('@/routes/breadcrumbs', () => ({ AppBreadcrumbs: () => null }))
vi.mock('@/features/auth/use-abilities', () => ({
  useAbilities: () => ({ can: () => false, hasRole: (role: string) => hasRoleMock(role), roles: [], isLoading: false }),
}))

const SECRET = 'sk-or-must-never-appear'

const WRITES_POLICY = {
  soglia: { creazione: 10, modifica: 10, eliminazione: 10 },
  finestra_ms: 300000,
  gruppo_massimo: 50,
  limite_ora: { creazione: 100, modifica: 100, eliminazione: 10 },
  limite_giorno: { creazione: 300, modifica: 300, eliminazione: 30 },
}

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
    },
    chain: { positions: [{ model_id: 'deepseek/deepseek-v4-flash-0731', reasoning_effort: null, preferred_provider: null }] },
    routing: { zdr: true, data_collection: 'deny', require_parameters: true },
    instructions: { instruction_sections: { role: 'Aiuta.', format: 'Tabelle brevi.' }, instructions_max_chars: 8000 },
    empty_screen: {
      it: { text: 'Chiedimi i dati', suggestions: ['Leggi A', 'Scrivi B', 'Guida C'] },
      en: { text: 'Ask me for data', suggestions: ['Read A', 'Write B', 'Guide C'] },
    },
    writes: { policy: WRITES_POLICY, ceilings: null, ceilings_reason: 'unreachable' },
    advanced: { parameters: [], surfaces: { floating_enabled: false, page_enabled: false } },
  },
  updated_at: null,
  updated_by: null,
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
    fetchProvidersMock.mockResolvedValue({ items: [], speed: 'available' })
    fetchSettingsMock.mockResolvedValue(settings)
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

  it('shows the settings, the keys never, and the catalog of the active service when a model is added', async () => {
    const { container } = render(<AiAssistantSettingsPage />, { wrapper })

    expect(await screen.findByText('Service and keys')).toBeInTheDocument()
    fireEvent.click(await screen.findByRole('button', { name: 'Add a model' }))
    expect(await screen.findByText('catalog of openrouter, chosen deepseek/deepseek-v4-flash-0731')).toBeInTheDocument()
    expect(screen.getByRole('textbox', { name: enInstructions.sections.role })).toHaveValue('Aiuta.')
    expect(screen.getByRole('textbox', { name: enInstructions.sections.format })).toHaveValue('Tabelle brevi.')
    expect(container.textContent).not.toContain(SECRET)
  })

  it('opens with Service and keys, then General, then the other sections in their order', async () => {
    render(<AiAssistantSettingsPage />, { wrapper })

    await screen.findByText('Service and keys')
    const titles = screen.getAllByRole('region').map((region) => region.getAttribute('aria-labelledby')).map((id) => document.getElementById(id ?? '')?.textContent)
    expect(titles.slice(0, 3)).toEqual(['Service and keys', 'General', 'Models'])
  })

  it('hands the catalog view the service of the service section, not a fixed one', async () => {
    fetchSettingsMock.mockResolvedValue({
      ...settings,
      sections: {
        ...settings.sections,
        service: { ...settings.sections.service, service: 'anthropic' },
        chain: { positions: [{ model_id: 'claude-x', reasoning_effort: null, preferred_provider: null }] },
      },
    })
    render(<AiAssistantSettingsPage />, { wrapper })
    fireEvent.click(await screen.findByRole('button', { name: 'Add a model' }))

    expect(await screen.findByText('catalog of anthropic, chosen claude-x')).toBeInTheDocument()
  })

  it('saves the chain section alone, with the added model after the main one and the defaults', async () => {
    render(<AiAssistantSettingsPage />, { wrapper })
    fireEvent.click(await screen.findByRole('button', { name: 'Add a model' }))
    fireEvent.click(await screen.findByRole('button', { name: 'Acme Text Pro' }))
    fireEvent.click(within(screen.getByRole('region', { name: 'Models' })).getByRole('button', { name: 'Save' }))

    await waitFor(() => expect(updateSectionMock).toHaveBeenCalledTimes(1))
    expect(updateSectionMock).toHaveBeenCalledWith('chain', {
      positions: [
        { model_id: 'deepseek/deepseek-v4-flash-0731', reasoning_effort: null, preferred_provider: null },
        { model_id: 'acme/text-pro', reasoning_effort: null, preferred_provider: null },
      ],
    })
  })

  it('saves only the changed instruction section and the caps, empty caps sent as null', async () => {
    render(<AiAssistantSettingsPage />, { wrapper })
    await screen.findByRole('region', { name: 'Models' })
    fireEvent.change(screen.getByRole('textbox', { name: enInstructions.sections.role }), { target: { value: 'Breve.' } })

    await waitFor(() => expect(within(screen.getByRole('region', { name: enInstructions.title })).getByRole('button', { name: enInstructions.save })).toBeEnabled())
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

  it('saves the routing section at each change, with its three values and no Save button', async () => {
    render(<AiAssistantSettingsPage />, { wrapper })
    const routing = within(await screen.findByRole('region', { name: 'Routing' }))

    expect(routing.queryByRole('button', { name: 'Save' })).not.toBeInTheDocument()
    fireEvent.click(routing.getAllByRole('switch')[0])

    await waitFor(() => expect(updateSectionMock).toHaveBeenCalledWith('routing', { ...settings.sections.routing, zdr: false }))
  })

  it('puts a routing control back to the saved value when the save fails', async () => {
    updateSectionMock.mockRejectedValue(new Error('refused'))
    render(<AiAssistantSettingsPage />, { wrapper })
    const routing = within(await screen.findByRole('region', { name: 'Routing' }))

    fireEvent.click(routing.getAllByRole('switch')[0])

    await waitFor(() => expect(updateSectionMock).toHaveBeenCalled())
    await waitFor(() => expect(routing.getAllByRole('switch')[0]).toBeChecked())
  })

  it('keeps the unsaved edits of another section after an automatic save', async () => {
    render(<AiAssistantSettingsPage />, { wrapper })
    const routing = within(await screen.findByRole('region', { name: 'Routing' }))
    fireEvent.change(screen.getByRole('textbox', { name: enInstructions.sections.role }), { target: { value: 'Breve.' } })

    fireEvent.click(routing.getAllByRole('switch')[0])

    await waitFor(() => expect(updateSectionMock).toHaveBeenCalledTimes(1))
    expect(screen.getByRole('textbox', { name: enInstructions.sections.role })).toHaveValue('Breve.')
  })

  it('lists the providers again after a routing change, without other gestures', async () => {
    render(<AiAssistantSettingsPage />, { wrapper })
    fireEvent.click(await screen.findByRole('button', { name: /Provider of/ }))
    await waitFor(() => expect(fetchProvidersMock).toHaveBeenCalledTimes(1))

    fireEvent.click(within(screen.getByRole('region', { name: 'Routing' })).getAllByRole('switch')[0])

    await waitFor(() => expect(fetchProvidersMock).toHaveBeenCalledTimes(2))
  })

  it('changes the service at once when the chain has no model', async () => {
    fetchSettingsMock.mockResolvedValue({ ...settings, sections: { ...settings.sections, chain: { positions: [] } } })
    render(<AiAssistantSettingsPage />, { wrapper })
    await screen.findByRole('region', { name: 'Models' })

    fireEvent.click(screen.getByRole('radio', { name: 'Anthropic' }))
    await waitFor(() => expect(updateSectionMock).toHaveBeenCalledWith('service', { service: 'anthropic' }))
  })

  it('asks before changing the service when a model was chosen and not yet saved, even with an empty saved chain', async () => {
    fetchSettingsMock.mockResolvedValue({ ...settings, sections: { ...settings.sections, chain: { positions: [] } } })
    render(<AiAssistantSettingsPage />, { wrapper })
    fireEvent.click(await screen.findByRole('button', { name: 'Add a model' }))
    fireEvent.click(await screen.findByRole('button', { name: 'Acme Text Pro' }))

    fireEvent.click(screen.getByRole('radio', { name: 'Anthropic' }))

    expect(await screen.findByRole('alertdialog')).toBeInTheDocument()
    expect(updateSectionMock).not.toHaveBeenCalled()
  })

  it('drops the models chosen and not saved once the service has changed', async () => {
    let server = { ...settings, sections: { ...settings.sections, chain: { positions: [] } } }
    fetchSettingsMock.mockImplementation(async () => server)
    updateSectionMock.mockImplementation(async (_section: string, payload: object) => {
      server = { ...server, sections: { ...server.sections, service: { ...server.sections.service, ...payload } } }
      return server
    })
    render(<AiAssistantSettingsPage />, { wrapper })
    fireEvent.click(await screen.findByRole('button', { name: 'Add a model' }))
    fireEvent.click(await screen.findByRole('button', { name: 'Acme Text Pro' }))
    fireEvent.click(screen.getByRole('radio', { name: 'Anthropic' }))
    fireEvent.click(await screen.findByRole('button', { name: 'Change service' }))
    await waitFor(() => expect(updateSectionMock).toHaveBeenCalledWith('service', { service: 'anthropic' }))

    await waitFor(() => expect(screen.getByRole('radio', { name: 'OpenRouter' })).toBeEnabled())
    fireEvent.click(screen.getByRole('radio', { name: 'OpenRouter' }))

    await waitFor(() => expect(updateSectionMock).toHaveBeenCalledTimes(2))
    expect(screen.queryByRole('alertdialog')).not.toBeInTheDocument()
  })

  it('shows the caps as dollar fields with two decimals and sends them with the decimal point', async () => {
    render(<AiAssistantSettingsPage />, { wrapper })
    await screen.findByRole('region', { name: 'Models' })
    const general = within(screen.getByRole('region', { name: 'General' }))
    const person = general.getByRole('textbox', { name: 'Per person' })

    expect(general.getByRole('textbox', { name: 'Total' })).toHaveValue('120,00')
    expect(general.getAllByText('$')).toHaveLength(2)
    fireEvent.change(person, { target: { value: '4,5' } })
    fireEvent.blur(person)
    expect(person).toHaveValue('4,50')
    fireEvent.click(general.getByRole('button', { name: 'Save' }))

    await waitFor(() =>
      expect(updateSectionMock).toHaveBeenCalledWith('general', { enabled: true, spend_cap_person_usd: '4.50', spend_cap_total_usd: '120.00' }),
    )
  })

  it('restores one instruction section by its own key', async () => {
    render(<AiAssistantSettingsPage />, { wrapper })
    await screen.findByRole('region', { name: 'Models' })

    fireEvent.click(screen.getAllByRole('button', { name: enInstructions.restoreSection })[0])

    await waitFor(() => expect(updateSectionMock).toHaveBeenCalledWith('instructions', { reset_instruction_sections: ['role'] }))
  })

  it('blocks a save with an instruction section over the limit and sends nothing', async () => {
    fetchSettingsMock.mockResolvedValue({
      ...settings,
      sections: { ...settings.sections, instructions: { instruction_sections: { role: 'Aiuta.' }, instructions_max_chars: 5 } },
    })
    render(<AiAssistantSettingsPage />, { wrapper })
    await screen.findByRole('region', { name: 'Models' })

    fireEvent.change(screen.getByRole('textbox', { name: enInstructions.sections.role }), { target: { value: 'Aiuta molto.' } })

    expect(screen.getByRole('button', { name: enInstructions.save })).toBeDisabled()
    expect(updateSectionMock).not.toHaveBeenCalled()
  })

  it('shows only the cards of the sections already built, not the placeholders', async () => {
    render(<AiAssistantSettingsPage />, { wrapper })
    await screen.findByRole('region', { name: 'Models' })

    // REQUIREMENT CHANGED (ticket 06): one «Models» card replaces model, reserves, reasoning level and provider
    expect(screen.getAllByRole('region')).toHaveLength(8)
    expect(screen.getByText('Service and keys')).toBeInTheDocument()
    expect(screen.getByRole('region', { name: 'Empty screen' })).toBeInTheDocument()
  })
})
