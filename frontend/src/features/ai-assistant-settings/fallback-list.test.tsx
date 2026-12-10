import { beforeAll, describe, expect, it, vi } from 'vitest'
import { fireEvent, render, screen } from '@testing-library/react'
import i18n from '@/i18n'
import { FallbackList } from '@/features/ai-assistant-settings/fallback-list'
import { fallbackListTexts } from '@/features/ai-assistant-settings/fallback-list-texts'
import type { ModelDescriptor } from '@/features/ai-assistant-settings/contracts'
import { unknownReserve } from '@/features/ai-assistant-settings/sections/fallbacks/reserve-descriptors'

/** Ticket 19: the ordered list of fallback models. The picking itself is the view of ticket 06 (`onAdd`). */

function model(id: string, name: string): ModelDescriptor {
  return {
    id,
    name,
    family: 'Acme',
    released_at: null,
    context_length: 100000,
    max_output_tokens: null,
    inputs: ['text'],
    outputs: ['text'],
    reasoning_levels: [],
    reasoning_default: null,
    reasoning_required: false,
    supports_tools: true,
    prices: { input: null, output: null, cache_read: null, cache_write: null, reasoning: null },
    tool_usage_7d: null,
    trend_rank: null,
  }
}

const one = model('acme/one', 'One')
const two = model('acme/two', 'Two')
const three = model('acme/three', 'Three')

beforeAll(async () => {
  i18n.addResourceBundle('it', 'aiAssistantSettings', { fallbackList: fallbackListTexts.it }, true, true)
  i18n.addResourceBundle('en', 'aiAssistantSettings', { fallbackList: fallbackListTexts.en }, true, true)
  await i18n.changeLanguage('it')
})

describe('FallbackList', () => {
  it('shows the empty text and the count when there is no reserve', () => {
    render(<FallbackList reserves={[]} onChange={vi.fn()} onAdd={vi.fn()} />)

    expect(screen.getByText(fallbackListTexts.it.empty)).toBeTruthy()
    expect(screen.getByText('0 di 4')).toBeTruthy()
  })

  it('lists the reserves in order with their position', () => {
    render(<FallbackList reserves={[one, two]} onChange={vi.fn()} onAdd={vi.fn()} />)

    const rows = screen.getAllByRole('listitem')
    expect(rows).toHaveLength(2)
    expect(rows[0].textContent).toContain('Riserva 1')
    expect(rows[0].textContent).toContain('One')
    expect(rows[1].textContent).toContain('Two')
  })

  it('shows a reserve that is not in the catalog as unknown, without claiming a capability', () => {
    const stranger = unknownReserve('acme/ghost')
    render(<FallbackList reserves={[one, stranger]} onChange={vi.fn()} onAdd={vi.fn()} />)

    expect(stranger.supports_tools).toBeNull()
    const rows = screen.getAllByRole('listitem')
    expect(rows[1].textContent).toContain(fallbackListTexts.it.unknown)
    expect(rows[0].textContent).not.toContain(fallbackListTexts.it.unknown)
  })

  it('moves a reserve up and down, and does not offer a move past the ends', () => {
    const onChange = vi.fn()
    render(<FallbackList reserves={[one, two, three]} onChange={onChange} onAdd={vi.fn()} />)

    fireEvent.click(screen.getByRole('button', { name: 'Sposta Three più in alto' }))
    expect(onChange).toHaveBeenLastCalledWith(['acme/one', 'acme/three', 'acme/two'])

    fireEvent.click(screen.getByRole('button', { name: 'Sposta One più in basso' }))
    expect(onChange).toHaveBeenLastCalledWith(['acme/two', 'acme/one', 'acme/three'])

    expect((screen.getByRole('button', { name: 'Sposta One più in alto' }) as HTMLButtonElement).disabled).toBe(true)
    expect((screen.getByRole('button', { name: 'Sposta Three più in basso' }) as HTMLButtonElement).disabled).toBe(true)
  })

  it('removes a reserve', () => {
    const onChange = vi.fn()
    render(<FallbackList reserves={[one, two]} onChange={onChange} onAdd={vi.fn()} />)

    fireEvent.click(screen.getByRole('button', { name: 'Togli One dalle riserve' }))

    expect(onChange).toHaveBeenCalledWith(['acme/two'])
  })

  it('asks the page to pick a model, and stops at the maximum', () => {
    const onAdd = vi.fn()
    const { rerender } = render(<FallbackList reserves={[one]} onChange={vi.fn()} onAdd={onAdd} />)
    fireEvent.click(screen.getByRole('button', { name: 'Aggiungi una riserva' }))
    expect(onAdd).toHaveBeenCalledTimes(1)

    rerender(<FallbackList reserves={[one, two, three, model('acme/four', 'Four')]} onChange={vi.fn()} onAdd={onAdd} />)
    expect((screen.getByRole('button', { name: 'Aggiungi una riserva' }) as HTMLButtonElement).disabled).toBe(true)
    expect(screen.getByText('Hai raggiunto il massimo di 4 riserve.')).toBeTruthy()
  })

  it('shows the server refusal next to the reserve it refers to', () => {
    render(<FallbackList reserves={[one, two]} errors={{ 2: 'La riserva non può essere il modello principale.' }} onChange={vi.fn()} onAdd={vi.fn()} />)

    const rows = screen.getAllByRole('listitem')
    expect(rows[1].textContent).toContain('La riserva non può essere il modello principale.')
    expect(rows[0].textContent).not.toContain('non può')
  })

  it('has the same keys in Italian and English', () => {
    expect(Object.keys(fallbackListTexts.en).sort()).toEqual(Object.keys(fallbackListTexts.it).sort())
  })
})
