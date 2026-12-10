import { beforeAll, describe, expect, it, vi } from 'vitest'
import { fireEvent, render, screen } from '@testing-library/react'
import i18n from '@/i18n'
import { aiServiceKeys as enTexts } from '@/i18n/locales/en-ai-service-keys'
import { aiServiceKeys as itTexts } from '@/i18n/locales/it-ai-service-keys'
import { ServiceSelector } from '@/features/ai-assistant-settings/service-keys/service-selector'
import { ServiceKeyField } from '@/features/ai-assistant-settings/service-keys/service-key-field'
import { PriceEditor } from '@/features/ai-assistant-settings/service-keys/price-editor'
import { initialPriceDraft, isPriceDraftComplete, toPricesPayload } from '@/features/ai-assistant-settings/service-keys/price-draft'
import type { ServiceCredentialStatus } from '@/features/ai-assistant-settings/contracts'

const FAKE_KEY = 'sk-test-FAKE-SECRET-1234-abcd'

const savedStatus: ServiceCredentialStatus = {
  present: true,
  last_four: 'abcd',
  updated_at: '2026-12-10T09:30:00Z',
  updated_by: { id: 7, name: 'Maria Rossi' },
}
const emptyStatus: ServiceCredentialStatus = { present: false, last_four: null, updated_at: null, updated_by: null }

beforeAll(async () => {
  i18n.addResourceBundle('en', 'aiServiceKeys', enTexts, true, true)
  i18n.addResourceBundle('it', 'aiServiceKeys', itTexts, true, true)
  await i18n.changeLanguage('en')
})

describe('ServiceSelector', () => {
  it('shows the three services and reports the choice', () => {
    const onChange = vi.fn()
    render(<ServiceSelector value="openrouter" onChange={onChange} />)

    expect(screen.getAllByRole('radio').map((radio) => radio.textContent)).toEqual(['OpenRouter', 'Anthropic', 'OpenAI'])
    fireEvent.click(screen.getByRole('radio', { name: 'Anthropic' }))
    expect(onChange).toHaveBeenCalledWith('anthropic')
  })
})

describe('ServiceKeyField', () => {
  it('is write-only: password input, empty, never the saved key; shows presence, last four, author and date', () => {
    render(
      <ServiceKeyField service="anthropic" status={savedStatus} value="" markedForRemoval={false} onValueChange={vi.fn()} onToggleRemoval={vi.fn()} />,
    )

    const input = screen.getByLabelText('Anthropic key')
    expect(input).toHaveAttribute('type', 'password')
    expect(input).toHaveAttribute('autocomplete', 'new-password')
    expect(input).toHaveValue('')
    expect(screen.getByText('Present')).toBeInTheDocument()
    expect(screen.getByText(/last 4 characters: abcd/)).toBeInTheDocument()
    expect(screen.getByText(/by Maria Rossi/)).toBeInTheDocument()
    expect(document.body.textContent).not.toContain(FAKE_KEY)
  })

  it('reports typing and hides the removal when no key is saved', () => {
    const onValueChange = vi.fn()
    render(
      <ServiceKeyField service="openai" status={emptyStatus} value="" markedForRemoval={false} onValueChange={onValueChange} onToggleRemoval={vi.fn()} />,
    )

    fireEvent.change(screen.getByLabelText('OpenAI key'), { target: { value: FAKE_KEY } })
    expect(onValueChange).toHaveBeenCalledWith(FAKE_KEY)
    expect(screen.getByText('Not set')).toBeInTheDocument()
    expect(screen.queryByRole('button', { name: 'Remove the key' })).not.toBeInTheDocument()
  })

  it('marks the removal explicitly and can cancel it', () => {
    const onToggleRemoval = vi.fn()
    const { rerender } = render(
      <ServiceKeyField service="anthropic" status={savedStatus} value="" markedForRemoval={false} onValueChange={vi.fn()} onToggleRemoval={onToggleRemoval} />,
    )
    fireEvent.click(screen.getByRole('button', { name: 'Remove the key' }))
    expect(onToggleRemoval).toHaveBeenCalledTimes(1)

    rerender(
      <ServiceKeyField service="anthropic" status={savedStatus} value="" markedForRemoval onValueChange={vi.fn()} onToggleRemoval={onToggleRemoval} />,
    )
    expect(screen.getByText('The key will be removed when you save.')).toBeInTheDocument()
    expect(screen.getByLabelText('Anthropic key')).toBeDisabled()
    expect(screen.getByRole('button', { name: 'Cancel the removal' })).toBeInTheDocument()
  })

  it('shows the error of a rejected key as an alert', () => {
    render(
      <ServiceKeyField service="openai" status={savedStatus} value="" markedForRemoval={false} error="rejected" onValueChange={vi.fn()} onToggleRemoval={vi.fn()} />,
    )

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
