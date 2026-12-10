import { beforeAll, beforeEach, describe, expect, it, vi } from 'vitest'
import type { ReactNode } from 'react'
import { fireEvent, render, screen, waitFor, within } from '@testing-library/react'
import { QueryClient, QueryClientProvider } from '@tanstack/react-query'
import i18n from '@/i18n'
import { toast } from 'sonner'
import { aiServiceKeys as enTexts } from '@/i18n/locales/en-ai-service-keys'
import { aiSettingsKeys } from '@/features/ai-assistant-settings/hooks'
import { ServiceSection } from '@/features/ai-assistant-settings/sections/service/service-section'
import type { ServiceSectionData } from '@/features/ai-assistant-settings/sections/service/types'
import type { AiAssistantSettings } from '@/features/ai-assistant-settings/types'

const updateSectionMock = vi.fn()
const applyKeyMock = vi.fn()
const fetchSettingsMock = vi.fn()

vi.mock('sonner', () => ({ toast: { success: vi.fn(), error: vi.fn() } }))
vi.mock('@/features/ai-assistant-settings/api', () => ({
  fetchAiAssistantSettings: () => fetchSettingsMock(),
  updateAiAssistantSettingsSection: (section: string, payload: unknown) => updateSectionMock(section, payload),
  applyServiceKey: (service: string, key: string) => applyKeyMock(service, key),
}))

const FAKE_KEY = 'sk-ant-FAKE-SECRET-9999-wxyz'
const none = { present: false, last_four: null, updated_at: null, updated_by: null }

const data: ServiceSectionData = {
  service: 'openrouter',
  credentials: { openrouter: { ...none, present: true, last_four: '0000' }, anthropic: none, openai: none },
  key_error: null,
}

const MODEL = { model_id: 'acme/text-pro', reasoning_effort: null, preferred_provider: null }

function saved(section: ServiceSectionData, positions: unknown[] = []): AiAssistantSettings {
  return { sections: { service: section, chain: { positions } } as AiAssistantSettings['sections'], updated_at: null, updated_by: null }
}

/** `positions`: the models of the chain as the server holds them. */
function renderSection(section: ServiceSectionData = data, positions: unknown[] = [], chainDirty = false) {
  const client = new QueryClient({ defaultOptions: { queries: { retry: false } } })
  client.setQueryData(aiSettingsKeys.settings, saved(section, positions))
  fetchSettingsMock.mockResolvedValue(saved(section, positions))
  const wrapper = ({ children }: { children: ReactNode }) => <QueryClientProvider client={client}>{children}</QueryClientProvider>
  return render(<ServiceSection data={section} chainDirty={chainDirty} />, { wrapper })
}

beforeAll(async () => {
  i18n.addResourceBundle('en', 'aiServiceKeys', enTexts, true, true)
  await i18n.changeLanguage('en')
})

beforeEach(() => {
  updateSectionMock.mockReset()
  vi.mocked(toast.error).mockClear()
  applyKeyMock.mockReset().mockResolvedValue(saved(data))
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

  it('saves the service as soon as it is chosen, never a key, and has no Save button', async () => {
    renderSection()

    fireEvent.change(screen.getByLabelText('Anthropic key'), { target: { value: FAKE_KEY } })
    fireEvent.click(screen.getByRole('radio', { name: 'Anthropic' }))

    await waitFor(() => expect(updateSectionMock).toHaveBeenCalledWith('service', { service: 'anthropic' }))
    expect(JSON.stringify(updateSectionMock.mock.calls)).not.toContain('FAKE-SECRET')
    expect(screen.queryByRole('button', { name: 'Save' })).not.toBeInTheDocument()
  })

  it('keeps the apply and discard buttons inside the key field, so a long key cannot run under them', () => {
    renderSection()

    const input = screen.getByLabelText('Anthropic key')
    const field = input.parentElement as HTMLElement
    expect(within(field).getByRole('button', { name: 'Apply the key' })).toBeInTheDocument()
    expect(within(field).getByRole('button', { name: 'Discard the typed key' })).toBeInTheDocument()
    expect(input.className).toMatch(/pr-/)
  })

  it('has no price section: the prices of the direct services come from OpenRouter', () => {
    renderSection({ ...data, service: 'anthropic' })

    expect(screen.queryByLabelText('Model id')).not.toBeInTheDocument()
    expect(screen.queryByText('Model prices')).not.toBeInTheDocument()
    expect(screen.queryByRole('button', { name: 'Add model' })).not.toBeInTheDocument()
  })

  it('asks before leaving a service that has models, naming the service and what is lost', async () => {
    renderSection(data, [MODEL])

    fireEvent.click(screen.getByRole('radio', { name: 'Anthropic' }))

    const dialog = await screen.findByRole('alertdialog')
    expect(dialog).toHaveTextContent(/OpenRouter/)
    expect(dialog).toHaveTextContent(/models .* deleted/)
    expect(dialog).toHaveTextContent(/providers/)
    expect(screen.getByText(/Changing the service clears .*providers/)).toBeInTheDocument()
    expect(dialog).toHaveTextContent(/stays stopped/)
    expect(updateSectionMock).not.toHaveBeenCalled()
    fireEvent.click(screen.getByRole('button', { name: 'Change service' }))

    await waitFor(() => expect(updateSectionMock).toHaveBeenCalledWith('service', { service: 'anthropic' }))
  })

  it('asks too when the chain has models chosen and not yet saved', async () => {
    renderSection(data, [], true)

    fireEvent.click(screen.getByRole('radio', { name: 'Anthropic' }))

    expect(await screen.findByRole('alertdialog')).toBeInTheDocument()
    expect(updateSectionMock).not.toHaveBeenCalled()
  })

  it('keeps the previous service and saves nothing when the confirmation is cancelled', async () => {
    renderSection(data, [MODEL])

    fireEvent.click(screen.getByRole('radio', { name: 'Anthropic' }))
    fireEvent.click(await screen.findByRole('button', { name: 'Cancel' }))

    await waitFor(() => expect(screen.queryByRole('alertdialog')).not.toBeInTheDocument())
    expect(screen.getByRole('radio', { name: 'OpenRouter' })).toBeChecked()
    expect(updateSectionMock).not.toHaveBeenCalled()
  })

  it('goes back to the saved service and shows a message when the save fails', async () => {
    updateSectionMock.mockRejectedValue(new Error('refused'))
    renderSection()

    fireEvent.click(screen.getByRole('radio', { name: 'Anthropic' }))

    await waitFor(() => expect(toast.error).toHaveBeenCalled())
    expect(screen.getByRole('radio', { name: 'OpenRouter' })).toBeChecked()
  })

  it.each([
    ['rejected', 'The service rejected the key'],
    ['missing', 'The key of the active service is missing'],
  ] as const)('shows the %s state of the active key', (state, text) => {
    renderSection({ ...data, key_error: state })

    expect(screen.getByRole('alert')).toHaveTextContent(new RegExp(text.slice(0, 18)))
  })

  it('disables the service radios while the section saves, so a choice made meanwhile cannot be lost', async () => {
    updateSectionMock.mockImplementation(() => new Promise(() => {}))
    renderSection()

    fireEvent.click(screen.getByRole('radio', { name: 'Anthropic' }))

    await waitFor(() => expect(updateSectionMock).toHaveBeenCalled())
    for (const radio of screen.getAllByRole('radio')) expect(radio).toBeDisabled()
  })
})
