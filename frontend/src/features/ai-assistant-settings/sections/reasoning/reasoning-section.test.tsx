import { beforeEach, describe, expect, it, vi } from 'vitest'
import type { ReactNode } from 'react'
import { fireEvent, render, screen, waitFor } from '@testing-library/react'
import { QueryClient, QueryClientProvider } from '@tanstack/react-query'
import i18n from '@/i18n'
import type { ModelDescriptor } from '@/features/ai-assistant-settings/contracts'
import type { AiAssistantSettings } from '@/features/ai-assistant-settings/types'
import { ReasoningSection } from '@/features/ai-assistant-settings/sections/reasoning/reasoning-section'
import { unknownReserve } from '@/features/ai-assistant-settings/sections/fallbacks/reserve-descriptors'

/** Ticket 18: the section mounts the selector with the levels of the main model and saves the chosen one. */

const fetchSettingsMock = vi.fn()
const updateSectionMock = vi.fn()
let catalogModels: ModelDescriptor[] = []
const requestedServices: string[] = []
let catalogFails = false
const refetchCatalogMock = vi.fn()

vi.mock('@/features/ai-assistant-settings/api', () => ({
  fetchAiAssistantSettings: () => fetchSettingsMock(),
  updateAiAssistantSettingsSection: (section: string, payload: unknown) => updateSectionMock(section, payload),
  fetchAiModels: vi.fn(),
  fetchAiModelProviders: vi.fn(),
}))
vi.mock('@/features/ai-assistant-settings/catalog/catalog-api', () => ({
  useServiceCatalog: (service: string) => {
    requestedServices.push(service)
    if (catalogFails) return { data: undefined, isLoading: false, isError: true, refetch: refetchCatalogMock }
    return { data: { models: catalogModels, families: [] }, isLoading: false, isError: false, refetch: refetchCatalogMock }
  },
}))

function main(levels: string[], mandatory = false): ModelDescriptor {
  return { ...unknownReserve('acme/main'), name: 'Main', reasoning_levels: levels, reasoning_default: levels[0] ?? null, reasoning_required: mandatory }
}

function settings(effort: string | null, service = 'openrouter'): AiAssistantSettings {
  return {
    sections: { service: { service }, model: { model_id: 'acme/main' }, reasoning: { reasoning_effort: effort } },
    updated_at: null,
    updated_by: null,
  } as unknown as AiAssistantSettings
}

function renderSection(effort: string | null, service = 'openrouter') {
  fetchSettingsMock.mockResolvedValue(settings(effort, service))
  const client = new QueryClient({ defaultOptions: { queries: { retry: false } } })
  const wrapper = ({ children }: { children: ReactNode }) => <QueryClientProvider client={client}>{children}</QueryClientProvider>

  return render(<ReasoningSection data={{ reasoning_effort: effort }} />, { wrapper })
}

describe('ReasoningSection', () => {
  beforeEach(async () => {
    vi.clearAllMocks()
    requestedServices.length = 0
    catalogFails = false
    await i18n.changeLanguage('en')
  })

  it('offers the levels of the main model with its default selected', async () => {
    catalogModels = [main(['low', 'high'])]
    renderSection(null)

    expect(await screen.findByRole('radio', { name: 'Low (Default)' })).toBeChecked()
    expect(screen.getByRole('radio', { name: 'None' })).toBeTruthy()
  })

  it('reads the levels from the catalog of the active service', async () => {
    catalogModels = [main(['low', 'high'])]
    renderSection(null, 'anthropic')

    await screen.findByRole('radio', { name: 'High' })
    expect(requestedServices).toContain('anthropic')
  })

  it('has no "none" when the model requires reasoning', async () => {
    catalogModels = [main(['low', 'high'], true)]
    renderSection(null)

    await screen.findByRole('radio', { name: 'High' })
    expect(screen.queryByRole('radio', { name: 'None' })).toBeNull()
  })

  it('says so when the main model takes no level', async () => {
    catalogModels = [main([])]
    renderSection(null)

    expect(await screen.findByText('The main model takes no reasoning level.')).toBeTruthy()
  })

  it('says the catalog is not available, with a retry, instead of "the model takes no levels"', async () => {
    catalogFails = true
    renderSection(null)

    expect(await screen.findByRole('alert')).toHaveTextContent('The levels of the model could not be loaded.')
    expect(screen.queryByText('The main model takes no reasoning level.')).toBeNull()
    fireEvent.click(screen.getByRole('button', { name: 'Try again' }))
    expect(refetchCatalogMock).toHaveBeenCalled()
  })

  it('saves the level chosen', async () => {
    catalogModels = [main(['low', 'high'])]
    updateSectionMock.mockResolvedValue(settings('high'))
    renderSection(null)

    fireEvent.click(await screen.findByRole('radio', { name: 'High' }))
    fireEvent.click(screen.getByRole('button', { name: 'Save' }))

    await waitFor(() => expect(updateSectionMock).toHaveBeenCalledWith('reasoning', { reasoning_effort: 'high' }))
  })

  it('follows the level the server answers after another section changed it, when the form is untouched', async () => {
    catalogModels = [main(['low', 'high'])]
    updateSectionMock.mockResolvedValue(settings(null))
    const { rerender } = renderSection('high')
    await screen.findByRole('radio', { name: 'High' })

    rerender(<ReasoningSection data={{ reasoning_effort: null }} />)
    fireEvent.click(screen.getByRole('button', { name: 'Save' }))

    await waitFor(() => expect(updateSectionMock).toHaveBeenCalledWith('reasoning', { reasoning_effort: null }))
  })

  it('does not take a level away from the form that has unsaved changes', async () => {
    catalogModels = [main(['low', 'high'])]
    updateSectionMock.mockResolvedValue(settings('low'))
    const { rerender } = renderSection(null)
    fireEvent.click(await screen.findByRole('radio', { name: 'None' }))

    rerender(<ReasoningSection data={{ reasoning_effort: 'high' }} />)
    fireEvent.click(screen.getByRole('button', { name: 'Save' }))

    await waitFor(() => expect(updateSectionMock).toHaveBeenCalledWith('reasoning', { reasoning_effort: 'none' }))
  })

  it('locks the form while the save is in progress', async () => {
    catalogModels = [main(['low', 'high'])]
    updateSectionMock.mockReturnValue(new Promise(() => {}))
    renderSection(null)
    const high = await screen.findByRole('radio', { name: 'High' })

    fireEvent.click(screen.getByRole('button', { name: 'Save' }))

    await waitFor(() => expect(high).toBeDisabled())
  })
})

