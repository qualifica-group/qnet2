import { beforeAll, beforeEach, describe, expect, it, vi } from 'vitest'
import type { ReactNode } from 'react'
import { fireEvent, render, screen, waitFor, within } from '@testing-library/react'
import { QueryClient, QueryClientProvider } from '@tanstack/react-query'
import i18n from '@/i18n'
import { aiServiceKeys as enTexts } from '@/i18n/locales/en-ai-service-keys'
import { ServiceSection } from '@/features/ai-assistant-settings/sections/service/service-section'
import type { ServiceSectionData } from '@/features/ai-assistant-settings/sections/service/types'
import type { AiAssistantSettings } from '@/features/ai-assistant-settings/types'

const updateSectionMock = vi.fn()
const applyKeyMock = vi.fn()
const suggestedMock = vi.fn()
const settingsMock = vi.fn()

vi.mock('@/features/ai-assistant-settings/api', () => ({
  updateAiAssistantSettingsSection: (section: string, payload: unknown) => updateSectionMock(section, payload),
  fetchAiAssistantSettings: () => settingsMock(),
  applyServiceKey: (service: string, key: string) => applyKeyMock(service, key),
}))
vi.mock('@/features/ai-assistant-settings/service-keys/suggested-prices', async (importOriginal) => ({
  ...(await importOriginal<typeof import('@/features/ai-assistant-settings/service-keys/suggested-prices')>()),
  fetchSuggestedPrices: (service: string, modelId: string) => suggestedMock(service, modelId),
}))

const FAKE_KEY = 'sk-ant-FAKE-SECRET-9999-wxyz'
const none = { present: false, last_four: null, updated_at: null, updated_by: null }

const data: ServiceSectionData = {
  service: 'openrouter',
  credentials: { openrouter: { ...none, present: true, last_four: '0000' }, anthropic: none, openai: none },
  key_error: null,
  direct_prices: [],
}

function saved(section: ServiceSectionData): AiAssistantSettings {
  return { sections: { service: section } as AiAssistantSettings['sections'], updated_at: null, updated_by: null }
}

function renderSection(section: ServiceSectionData = data) {
  const client = new QueryClient({ defaultOptions: { queries: { retry: false } } })
  const wrapper = ({ children }: { children: ReactNode }) => <QueryClientProvider client={client}>{children}</QueryClientProvider>
  return render(<ServiceSection data={section} />, { wrapper })
}

beforeAll(async () => {
  i18n.addResourceBundle('en', 'aiServiceKeys', enTexts, true, true)
  await i18n.changeLanguage('en')
})

beforeEach(() => {
  updateSectionMock.mockReset()
  applyKeyMock.mockReset().mockResolvedValue(saved(data))
  suggestedMock.mockReset().mockResolvedValue(null)
  settingsMock.mockReset().mockResolvedValue({ sections: {} })
  updateSectionMock.mockImplementation(async () => saved(data))
})

describe('ServiceSection', () => {
  it('lists the three services as radios, each with its own key field and status, and never shows a saved key', () => {
    const { container } = renderSection()

    expect(screen.getAllByRole('radio')).toHaveLength(3)
    for (const name of ['OpenRouter', 'Anthropic', 'OpenAI']) expect(screen.getByRole('radio', { name })).toBeInTheDocument()
    expect(screen.getByRole('radio', { name: 'OpenRouter' })).toBeChecked()
    for (const name of ['OpenRouter key', 'Anthropic key', 'OpenAI key']) {
      const input = screen.getByLabelText(name)
      expect(input).toHaveAttribute('type', 'text')
      expect(input).toHaveValue('')
    }
    expect(screen.getByText(/last 4 characters: 0000/)).toBeInTheDocument()
    expect(screen.getAllByText('Not set')).toHaveLength(2)
    expect(container.textContent).not.toContain(FAKE_KEY)
  })

  it('applies a key at once with the check mark, without saving the section', async () => {
    renderSection()

    fireEvent.change(screen.getByLabelText('OpenAI key'), { target: { value: FAKE_KEY } })
    fireEvent.click(screen.getAllByRole('button', { name: 'Apply the key' })[2])

    await waitFor(() => expect(applyKeyMock).toHaveBeenCalledWith('openai', FAKE_KEY))
    await waitFor(() => expect(screen.getByLabelText('OpenAI key')).toHaveValue(''))
    expect(updateSectionMock).not.toHaveBeenCalled()
  })

  it('does not save the section on Enter in a key field', async () => {
    renderSection()

    fireEvent.change(screen.getByLabelText('Anthropic key'), { target: { value: FAKE_KEY } })
    fireEvent.keyDown(screen.getByLabelText('Anthropic key'), { key: 'Enter' })

    await waitFor(() => expect(applyKeyMock).toHaveBeenCalledWith('anthropic', FAKE_KEY))
    expect(updateSectionMock).not.toHaveBeenCalled()
  })

  it('saves only the service chosen, never a key', async () => {
    renderSection()

    fireEvent.change(screen.getByLabelText('Anthropic key'), { target: { value: FAKE_KEY } })
    fireEvent.click(screen.getByRole('radio', { name: 'Anthropic' }))
    fireEvent.click(screen.getByRole('button', { name: 'Save' }))

    await waitFor(() => expect(updateSectionMock).toHaveBeenCalled())
    expect(updateSectionMock.mock.calls[0][1]).toEqual({ service: 'anthropic' })
    expect(JSON.stringify(updateSectionMock.mock.calls)).not.toContain('FAKE-SECRET')
  })

  it('saves after the service goes back to a service without prices, whatever an unfinished row of the other one holds', async () => {
    renderSection()

    fireEvent.click(screen.getByRole('radio', { name: 'Anthropic' }))
    fireEvent.change(screen.getByLabelText('Model id'), { target: { value: 'claude-new' } })
    fireEvent.click(screen.getByRole('button', { name: 'Add model' }))
    await screen.findByRole('group', { name: /claude-new/ })
    fireEvent.click(screen.getByRole('radio', { name: 'OpenRouter' }))
    fireEvent.click(screen.getByRole('button', { name: 'Save' }))

    await waitFor(() => expect(updateSectionMock).toHaveBeenCalledWith('service', { direct_prices: [] }))
  })

  it('keeps the reasoning price the catalog suggests for the model added', async () => {
    suggestedMock.mockResolvedValue({ input: '3', output: '15', cache_read: null, cache_write: null, reasoning: '20' })
    renderSection()

    fireEvent.click(screen.getByRole('radio', { name: 'Anthropic' }))
    fireEvent.change(screen.getByLabelText('Model id'), { target: { value: 'claude-new' } })
    fireEvent.click(screen.getByRole('button', { name: 'Add model' }))
    await screen.findByRole('group', { name: /claude-new/ })
    fireEvent.click(screen.getByRole('button', { name: 'Save' }))

    await waitFor(() => expect(updateSectionMock).toHaveBeenCalled())
    expect(updateSectionMock.mock.calls[0][1].direct_prices[0].prices.reasoning).toBe('20')
  })

  it('does not erase the id typed while the suggestion for the previous one arrives', async () => {
    let release: (value: unknown) => void = () => {}
    suggestedMock.mockImplementation(() => new Promise((resolve) => { release = resolve }))
    renderSection({ ...data, service: 'anthropic' })

    fireEvent.change(screen.getByLabelText('Model id'), { target: { value: 'claude-a' } })
    fireEvent.click(screen.getByRole('button', { name: 'Add model' }))
    fireEvent.change(screen.getByLabelText('Model id'), { target: { value: 'claude-b' } })
    release(null)

    await screen.findByRole('group', { name: /claude-a/ })
    expect(screen.getByLabelText('Model id')).toHaveValue('claude-b')
  })

  it('limits the model id to the length the server accepts', () => {
    renderSection({ ...data, service: 'anthropic' })

    expect(screen.getByLabelText('Model id')).toHaveAttribute('maxlength', '120')
  })

  it('refuses a price with more than 6 decimals before sending', async () => {
    suggestedMock.mockResolvedValue({ input: '1', output: '1.1234567', cache_read: null, cache_write: null, reasoning: null })
    renderSection()

    fireEvent.click(screen.getByRole('radio', { name: 'Anthropic' }))
    fireEvent.change(screen.getByLabelText('Model id'), { target: { value: 'claude-new' } })
    fireEvent.click(screen.getByRole('button', { name: 'Add model' }))
    await screen.findByLabelText('Input')
    fireEvent.click(screen.getByRole('button', { name: 'Save' }))

    await waitFor(() => expect(screen.getAllByRole('alert').length).toBeGreaterThan(0))
    expect(updateSectionMock).not.toHaveBeenCalled()
  })

  it('warns that changing the service clears the model choice, and shows the price editor for a direct service', async () => {
    renderSection()

    expect(screen.queryByRole('status')).not.toBeInTheDocument()
    fireEvent.click(screen.getByRole('radio', { name: 'Anthropic' }))

    expect(screen.getByRole('status')).toHaveTextContent(/cleared and must be chosen again/)
    expect(screen.getByLabelText('Model id')).toBeInTheDocument()
  })

  it('adds a model with the prices suggested by the public catalog, and refuses to save without input and output', async () => {
    suggestedMock.mockResolvedValue({ input: '3', output: '15', cache_read: '0.3', cache_write: null, reasoning: null })
    renderSection()

    fireEvent.click(screen.getByRole('radio', { name: 'Anthropic' }))
    fireEvent.change(screen.getByLabelText('Model id'), { target: { value: 'claude-sonnet-4-5' } })
    fireEvent.click(screen.getByRole('button', { name: 'Add model' }))

    const editor = await screen.findByRole('group', { name: /claude-sonnet-4-5/ })
    expect(within(editor).getByLabelText('Input')).toHaveValue('3')
    expect(within(editor).getByLabelText('Output')).toHaveValue('15')

    fireEvent.change(within(editor).getByLabelText('Output'), { target: { value: '' } })
    fireEvent.click(screen.getByRole('button', { name: 'Save' }))
    await waitFor(() => expect(within(editor).getByRole('alert')).toBeInTheDocument())
    expect(updateSectionMock).not.toHaveBeenCalled()

    fireEvent.change(within(editor).getByLabelText('Output'), { target: { value: '15' } })
    fireEvent.click(screen.getByRole('button', { name: 'Save' }))
    await waitFor(() => expect(updateSectionMock).toHaveBeenCalled())
    expect(updateSectionMock.mock.calls[0][1]).toMatchObject({
      service: 'anthropic',
      direct_prices: [{ service: 'anthropic', model_id: 'claude-sonnet-4-5', prices: { input: '3', output: '15', cache_read: '0.3', cache_write: null } }],
    })
  })

  it('keeps the edits made while the suggested prices are awaited, and adds the model only once', async () => {
    let release: (value: unknown) => void = () => {}
    suggestedMock.mockImplementation((_service: string, modelId: string) => (modelId === 'claude-new' ? new Promise((resolve) => { release = resolve }) : Promise.resolve(null)))
    const existing = { service: 'anthropic' as const, model_id: 'claude-old', prices: { input: '1', output: '5', cache_read: null, cache_write: null, reasoning: null } }
    renderSection({ ...data, service: 'anthropic', direct_prices: [existing] })

    fireEvent.change(screen.getByLabelText('Model id'), { target: { value: 'claude-new' } })
    const add = screen.getByRole('button', { name: 'Add model' })
    fireEvent.click(add)
    fireEvent.click(add)
    expect(add).toBeDisabled()
    const old = screen.getByRole('group', { name: /claude-old/ })
    fireEvent.change(within(old).getByLabelText('Output'), { target: { value: '99' } })
    release({ input: '3', output: '15', cache_read: null, cache_write: null, reasoning: null })

    const added = await screen.findByRole('group', { name: /claude-new/ })
    expect(within(added).getByLabelText('Input')).toHaveValue('3')
    expect(screen.getAllByRole('group', { name: /claude-new/ })).toHaveLength(1)
    expect(within(screen.getByRole('group', { name: /claude-old/ })).getByLabelText('Output')).toHaveValue('99')
  })

  it('offers the prices of the chosen models that have none, prefilled from the catalog', async () => {
    settingsMock.mockResolvedValue({ sections: { model: { model_id: 'claude-sonnet-4-5', service: 'anthropic' }, fallbacks: { reserves: ['claude-haiku-4-5', 'claude-opus-5-5'] } } })
    suggestedMock.mockImplementation(async (_service: string, modelId: string) => (modelId === 'claude-sonnet-4-5' ? { input: '3', output: '15', cache_read: '0.3', cache_write: null, reasoning: null } : null))
    const saved = { service: 'anthropic' as const, model_id: 'claude-haiku-4-5', prices: { input: '1', output: '5', cache_read: null, cache_write: null, reasoning: null } }
    renderSection({ ...data, service: 'anthropic', direct_prices: [saved] })

    expect(await screen.findByRole('button', { name: 'Set the prices of claude-opus-5-5' })).toBeInTheDocument()
    expect(screen.queryByRole('button', { name: 'Set the prices of claude-haiku-4-5' })).not.toBeInTheDocument()
    fireEvent.click(screen.getByRole('button', { name: 'Set the prices of claude-sonnet-4-5' }))

    const editor = await screen.findByRole('group', { name: /claude-sonnet-4-5/ })
    expect(within(editor).getByLabelText('Input')).toHaveValue('3')
    expect(within(editor).getByLabelText('Output')).toHaveValue('15')
    expect(screen.queryByRole('button', { name: 'Set the prices of claude-sonnet-4-5' })).not.toBeInTheDocument()
  })

  it('does not offer the chosen models of another service while the service is being changed', async () => {
    settingsMock.mockResolvedValue({ sections: { model: { model_id: 'claude-sonnet-4-5', service: 'anthropic' }, fallbacks: { reserves: [] } } })
    renderSection({ ...data, service: 'anthropic' })

    fireEvent.click(screen.getByRole('radio', { name: 'OpenAI' }))

    await waitFor(() => expect(settingsMock).toHaveBeenCalled())
    expect(screen.queryByRole('button', { name: /Set the prices of/ })).not.toBeInTheDocument()
  })

  it.each([
    ['rejected', 'The service rejected the key'],
    ['missing', 'The key of the active service is missing'],
  ] as const)('shows the %s state of the active key', (state, text) => {
    renderSection({ ...data, key_error: state })

    expect(screen.getByRole('alert')).toHaveTextContent(new RegExp(text.slice(0, 18)))
  })
})
