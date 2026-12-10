import { beforeAll, beforeEach, describe, expect, it, vi } from 'vitest'
import type { ReactNode } from 'react'
import { fireEvent, render, screen, waitFor } from '@testing-library/react'
import { QueryClient, QueryClientProvider } from '@tanstack/react-query'
import i18n from '@/i18n'
import { aiServiceKeys as enTexts } from '@/i18n/locales/en-ai-service-keys'
import { ServiceSection } from '@/features/ai-assistant-settings/sections/service/service-section'
import type { ServiceSectionData } from '@/features/ai-assistant-settings/sections/service/types'
import type { AiAssistantSettings } from '@/features/ai-assistant-settings/types'

const updateSectionMock = vi.fn()
const applyKeyMock = vi.fn()

vi.mock('@/features/ai-assistant-settings/api', () => ({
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

  it('has no price section: the prices of the direct services come from OpenRouter', () => {
    renderSection({ ...data, service: 'anthropic' })

    expect(screen.queryByLabelText('Model id')).not.toBeInTheDocument()
    expect(screen.queryByText('Model prices')).not.toBeInTheDocument()
    expect(screen.queryByRole('button', { name: 'Add model' })).not.toBeInTheDocument()
  })

  it('warns that changing the service clears the model choice, and saves only the service', async () => {
    renderSection()

    expect(screen.queryByRole('status')).not.toBeInTheDocument()
    fireEvent.click(screen.getByRole('radio', { name: 'Anthropic' }))
    expect(screen.getByRole('status')).toHaveTextContent(/cleared and must be chosen again/)
    fireEvent.click(screen.getByRole('button', { name: 'Save' }))

    await waitFor(() => expect(updateSectionMock).toHaveBeenCalledWith('service', { service: 'anthropic' }))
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
    fireEvent.click(screen.getByRole('button', { name: 'Save' }))

    await waitFor(() => expect(screen.getByRole('button', { name: 'Saving...' })).toBeDisabled())
    for (const radio of screen.getAllByRole('radio')) expect(radio).toBeDisabled()
  })
})
