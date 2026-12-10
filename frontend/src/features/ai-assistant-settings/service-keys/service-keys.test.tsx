import { beforeAll, beforeEach, describe, expect, it, vi } from 'vitest'
import type { ReactNode } from 'react'
import { fireEvent, render, screen, waitFor, within } from '@testing-library/react'
import { QueryClient, QueryClientProvider } from '@tanstack/react-query'
import i18n from '@/i18n'
import { aiServiceKeys as enTexts } from '@/i18n/locales/en-ai-service-keys'
import { aiServiceKeys as itTexts } from '@/i18n/locales/it-ai-service-keys'
import { ServiceKeyField } from '@/features/ai-assistant-settings/service-keys/service-key-field'
import { PriceEditor } from '@/features/ai-assistant-settings/service-keys/price-editor'
import { initialPriceDraft, isPriceDraftComplete, toPricesPayload } from '@/features/ai-assistant-settings/service-keys/price-draft'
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

describe('price draft', () => {
  const suggested = { input: '1.25', output: '10', cache_read: '0.125', cache_write: null, reasoning: null }
  const saved = { input: '2', output: '8', cache_read: null, cache_write: null, reasoning: null }

  it('starts from the saved prices, else from the suggestion, else empty', () => {
    expect(initialPriceDraft(saved, suggested)).toEqual({ input: '2', output: '8', cache_read: '', cache_write: '' })
    expect(initialPriceDraft(null, suggested)).toEqual({ input: '1.25', output: '10', cache_read: '0.125', cache_write: '' })
    expect(initialPriceDraft(null, null)).toEqual({ input: '', output: '', cache_read: '', cache_write: '' })
  })

  it('is complete only with a non-negative input and output', () => {
    expect(isPriceDraftComplete({ input: '1', output: '0', cache_read: '', cache_write: '' })).toBe(true)
    expect(isPriceDraftComplete({ input: '', output: '1', cache_read: '', cache_write: '' })).toBe(false)
    expect(isPriceDraftComplete({ input: '1', output: '-1', cache_read: '', cache_write: '' })).toBe(false)
    expect(isPriceDraftComplete({ input: '1', output: 'abc', cache_read: '', cache_write: '' })).toBe(false)
    expect(isPriceDraftComplete({ input: '1', output: '2', cache_read: '-3', cache_write: '' })).toBe(false)
  })

  it('builds the payload prices: empty optional fields become null and reasoning is kept', () => {
    expect(toPricesPayload({ input: ' 1.5 ', output: '2', cache_read: '', cache_write: '0.5' }, '9')).toEqual({
      input: '1.5',
      output: '2',
      cache_read: null,
      cache_write: '0.5',
      reasoning: '9',
    })
  })
})

describe('PriceEditor', () => {
  const draft = { input: '', output: '', cache_read: '', cache_write: '' }

  it('edits one field at a time and flags the missing mandatory prices', () => {
    const onChange = vi.fn()
    render(<PriceEditor modelId="gpt-5" draft={draft} suggested={null} onChange={onChange} />)

    fireEvent.change(screen.getByLabelText('Input'), { target: { value: '1.25' } })
    expect(onChange).toHaveBeenCalledWith({ ...draft, input: '1.25' })
    const alert = screen.getByRole('alert')
    expect(alert).toHaveTextContent('Input and output are required before saving.')
    for (const name of ['Input', 'Output']) {
      expect(screen.getByLabelText(name)).toHaveAttribute('aria-invalid', 'true')
      expect(screen.getByLabelText(name).getAttribute('aria-describedby')).toContain(alert.id)
    }
    expect(screen.getByLabelText('Cache read')).not.toHaveAttribute('aria-invalid', 'true')
    expect(screen.getByText('No suggested price: the OpenRouter public price list, which the suggestions come from, does not list this model. Enter the prices by hand.')).toBeInTheDocument()
  })

  it('offers the suggested prices and applies them on request', () => {
    const onChange = vi.fn()
    const suggested = { input: '1.25', output: '10', cache_read: '0.125', cache_write: null, reasoning: null }
    render(<PriceEditor modelId="gpt-5" draft={draft} suggested={suggested} onChange={onChange} />)

    fireEvent.click(screen.getByRole('button', { name: 'Use the suggested prices' }))
    expect(onChange).toHaveBeenCalledWith({ input: '1.25', output: '10', cache_read: '0.125', cache_write: '' })
  })

  it('shows no error once input and output are valid', () => {
    render(<PriceEditor modelId="gpt-5" draft={{ input: '1', output: '2', cache_read: '', cache_write: '' }} suggested={null} onChange={vi.fn()} />)

    expect(screen.queryByRole('alert')).not.toBeInTheDocument()
  })
})
