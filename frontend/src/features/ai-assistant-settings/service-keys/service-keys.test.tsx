import { beforeAll, beforeEach, describe, expect, it, vi } from 'vitest'
import type { ReactNode } from 'react'
import { fireEvent, render, screen, waitFor, within } from '@testing-library/react'
import { QueryClient, QueryClientProvider } from '@tanstack/react-query'
import i18n from '@/i18n'
import { aiServiceKeys as enTexts } from '@/i18n/locales/en-ai-service-keys'
import { aiServiceKeys as itTexts } from '@/i18n/locales/it-ai-service-keys'
import { ServiceKeyField } from '@/features/ai-assistant-settings/service-keys/service-key-field'
import type { ServiceCredentialStatus } from '@/features/ai-assistant-settings/contracts'

const applyKeyMock = vi.fn()
const removeKeyMock = vi.fn()

vi.mock('@/features/ai-assistant-settings/api', () => ({
  applyServiceKey: (service: string, key: string) => applyKeyMock(service, key),
  removeServiceKey: (service: string) => removeKeyMock(service),
}))

const FAKE_KEY = 'sk-test-FAKE-SECRET-1234-abcd'

const savedStatus: ServiceCredentialStatus = {
  present: true,
  last_four: 'abcd',
  updated_at: '2026-12-10T09:30:00Z',
  updated_by: { id: 7, name: 'Maria Rossi' },
}
const emptyStatus: ServiceCredentialStatus = { present: false, last_four: null, updated_at: null, updated_by: null }

function renderField(node: ReactNode) {
  const client = new QueryClient({ defaultOptions: { queries: { retry: false }, mutations: { retry: false } } })
  return render(<QueryClientProvider client={client}>{node}</QueryClientProvider>)
}

beforeAll(async () => {
  i18n.addResourceBundle('en', 'aiServiceKeys', enTexts, true, true)
  i18n.addResourceBundle('it', 'aiServiceKeys', itTexts, true, true)
  await i18n.changeLanguage('en')
})

beforeEach(() => {
  applyKeyMock.mockReset().mockResolvedValue({ sections: {} })
  removeKeyMock.mockReset().mockResolvedValue({ sections: {} })
})

describe('ServiceKeyField', () => {
  it('shows the typed key in clear, never prefilled, with no autocomplete or spell check; shows presence, last four, author and date', () => {
    renderField(<ServiceKeyField service="anthropic" status={savedStatus} />)

    const input = screen.getByLabelText('Anthropic key')
    expect(input).toHaveAttribute('type', 'text')
    expect(input).toHaveAttribute('autocomplete', 'off')
    expect(input).toHaveAttribute('spellcheck', 'false')
    expect(input).toHaveValue('')
    expect(screen.getByText('Present')).toBeInTheDocument()
    expect(screen.getByText(/last 4 characters: abcd/)).toBeInTheDocument()
    expect(screen.getByText(/by Maria Rossi/)).toBeInTheDocument()
    fireEvent.change(input, { target: { value: FAKE_KEY } })
    expect(input).toHaveValue(FAKE_KEY)
    expect(document.body.textContent).not.toContain('FAKE-SECRET-1234-abcd')
  })

  it('disables apply and discard while the field is empty or blank, and enables them once a key is typed', () => {
    renderField(<ServiceKeyField service="openai" status={emptyStatus} />)
    const apply = screen.getByRole('button', { name: 'Apply the key' })
    const discard = screen.getByRole('button', { name: 'Discard the typed key' })

    expect(apply).toBeDisabled()
    expect(discard).toBeDisabled()
    fireEvent.change(screen.getByLabelText('OpenAI key'), { target: { value: '   ' } })
    expect(apply).toBeDisabled()
    fireEvent.change(screen.getByLabelText('OpenAI key'), { target: { value: FAKE_KEY } })
    expect(apply).toBeEnabled()
    expect(discard).toBeEnabled()
    expect(screen.getByText('Not set')).toBeInTheDocument()
  })

  it('applies the key with the check mark, then empties the field', async () => {
    renderField(<ServiceKeyField service="anthropic" status={emptyStatus} />)

    fireEvent.change(screen.getByLabelText('Anthropic key'), { target: { value: FAKE_KEY } })
    fireEvent.click(screen.getByRole('button', { name: 'Apply the key' }))

    await waitFor(() => expect(screen.getByLabelText('Anthropic key')).toHaveValue(''))
    expect(applyKeyMock).toHaveBeenCalledWith('anthropic', FAKE_KEY)
  })

  it('applies the key with Enter without submitting the form around the field', async () => {
    const onSubmit = vi.fn((event: { preventDefault: () => void }) => event.preventDefault())
    renderField(
      <form onSubmit={onSubmit}>
        <ServiceKeyField service="openai" status={emptyStatus} />
      </form>,
    )

    fireEvent.change(screen.getByLabelText('OpenAI key'), { target: { value: FAKE_KEY } })
    fireEvent.keyDown(screen.getByLabelText('OpenAI key'), { key: 'Enter' })

    await waitFor(() => expect(applyKeyMock).toHaveBeenCalledWith('openai', FAKE_KEY))
    expect(onSubmit).not.toHaveBeenCalled()
  })

  it('does nothing on Enter while the field is empty, and still does not submit the form', () => {
    const onSubmit = vi.fn((event: { preventDefault: () => void }) => event.preventDefault())
    renderField(
      <form onSubmit={onSubmit}>
        <ServiceKeyField service="openai" status={emptyStatus} />
      </form>,
    )

    fireEvent.keyDown(screen.getByLabelText('OpenAI key'), { key: 'Enter' })

    expect(applyKeyMock).not.toHaveBeenCalled()
    expect(onSubmit).not.toHaveBeenCalled()
  })

  it.each([
    ['the cross', () => fireEvent.click(screen.getByRole('button', { name: 'Discard the typed key' }))],
    ['Escape', () => fireEvent.keyDown(screen.getByLabelText('Anthropic key'), { key: 'Escape' })],
  ])('goes back to the saved key with %s, without calling the server', (_name, act) => {
    renderField(<ServiceKeyField service="anthropic" status={savedStatus} />)

    fireEvent.change(screen.getByLabelText('Anthropic key'), { target: { value: FAKE_KEY } })
    act()

    expect(screen.getByLabelText('Anthropic key')).toHaveValue('')
    expect(applyKeyMock).not.toHaveBeenCalled()
  })

  it('keeps a key typed while the previous one is being applied, and ignores Escape until the answer', async () => {
    let answer: (value: unknown) => void = () => undefined
    applyKeyMock.mockReturnValue(new Promise((resolve) => (answer = resolve)))
    renderField(<ServiceKeyField service="anthropic" status={savedStatus} />)
    const input = screen.getByLabelText('Anthropic key')

    fireEvent.change(input, { target: { value: FAKE_KEY } })
    fireEvent.keyDown(input, { key: 'Enter' })
    await waitFor(() => expect(screen.getByLabelText('Apply the key')).toBeDisabled())
    fireEvent.keyDown(input, { key: 'Escape' })
    expect(input).toHaveValue(FAKE_KEY)
    fireEvent.change(input, { target: { value: 'sk-test-FAKE-SECOND-5678' } })
    answer({ sections: {} })

    await waitFor(() => expect(applyKeyMock).toHaveBeenCalledTimes(1))
    await waitFor(() => expect(screen.getByLabelText('Apply the key')).toBeEnabled())
    expect(input).toHaveValue('sk-test-FAKE-SECOND-5678')
  })

  it('shows the error next to the field and keeps what was typed when the server refuses the key', async () => {
    applyKeyMock.mockRejectedValue({ isAxiosError: true, response: { status: 422, data: { errors: { api_key: ['too short'] } } } })
    renderField(<ServiceKeyField service="anthropic" status={emptyStatus} />)

    fireEvent.change(screen.getByLabelText('Anthropic key'), { target: { value: FAKE_KEY } })
    fireEvent.click(screen.getByRole('button', { name: 'Apply the key' }))

    expect(await screen.findByRole('alert')).toHaveTextContent('The key was not applied.')
    expect(screen.getByLabelText('Anthropic key')).toHaveValue(FAKE_KEY)
    expect(screen.getByLabelText('Anthropic key')).toHaveAttribute('aria-invalid', 'true')
  })

  it('removes the key only after the confirmation', async () => {
    renderField(<ServiceKeyField service="anthropic" status={savedStatus} />)

    fireEvent.click(screen.getByRole('button', { name: 'Remove the key' }))
    const dialog = await screen.findByRole('alertdialog')
    fireEvent.click(within(dialog).getByRole('button', { name: 'Cancel' }))
    expect(removeKeyMock).not.toHaveBeenCalled()

    fireEvent.click(screen.getByRole('button', { name: 'Remove the key' }))
    fireEvent.click(within(await screen.findByRole('alertdialog')).getByRole('button', { name: 'Remove' }))
    await waitFor(() => expect(removeKeyMock).toHaveBeenCalledWith('anthropic'))
  })

  it('hides the removal when no key is saved', () => {
    renderField(<ServiceKeyField service="openai" status={emptyStatus} />)

    expect(screen.queryByRole('button', { name: 'Remove the key' })).not.toBeInTheDocument()
  })

  it('shows the error of a rejected key as an alert', () => {
    renderField(<ServiceKeyField service="openai" status={savedStatus} error="rejected" />)

    expect(screen.getByRole('alert')).toHaveTextContent('The service rejected the key.')
    expect(screen.getByLabelText('OpenAI key')).toHaveAttribute('aria-invalid', 'true')
  })
})
