import { afterEach, beforeAll, beforeEach, describe, expect, it, vi } from 'vitest'
import { QueryClient, QueryClientProvider } from '@tanstack/react-query'
import { fireEvent, render, screen } from '@testing-library/react'
import i18n from '@/i18n'
import { ChainModelsPanel } from '@/features/ai-assistant-settings/chain/chain-models-panel'
import type { ChainPosition } from '@/features/ai-assistant-settings/chain/chain-types'
import type { ModelDescriptor } from '@/features/ai-assistant-settings/contracts'
import { chainSection } from '@/i18n/locales/ai-assistant-settings/it-chain'

vi.mock('@/features/ai-assistant-settings/api', () => ({
  fetchProviderCatalog: () => Promise.resolve({ items: [{ name: 'Fast', tag: 'fast' }], speed: 'available' }),
}))
// The grid has its own test (it needs AG Grid and the UI scale).
vi.mock('@/features/ai-assistant-settings/provider-grid', () => ({
  ProviderGrid: (props: { providers: { tag: string }[]; onChange: (tag: string | null) => void }) => (
    <button type="button" onClick={() => props.onChange(props.providers[0].tag)}>
      pick first provider
    </button>
  ),
}))

/** Ticket 06, phase A: the «Modelli» panel is pure UI; saving and picking are wired by the page. */

const ROW_HEIGHT = 60
const texts = chainSection.chain.panel

function model(id: string, name: string, levels: string[] = []): ModelDescriptor {
  return {
    id,
    name,
    family: 'Acme',
    released_at: null,
    context_length: 100000,
    max_output_tokens: null,
    inputs: ['text'], outputs: ['text'],
    reasoning_levels: levels,
    reasoning_default: levels[0] ?? null,
    reasoning_required: false,
    supports_tools: true,
    prices: { input: null, output: null, cache_read: null, cache_write: null, reasoning: null },
    tool_usage_7d: null,
    trend_rank: null,
  }
}

const models = {
  'acme/one': model('acme/one', 'One', ['low', 'high']),
  'acme/two': model('acme/two', 'Two'),
  'acme/three': model('acme/three', 'Three'),
}
const position = (id: string): ChainPosition => ({ model_id: id, reasoning_effort: null, preferred_provider: null })
const chain = [position('acme/one'), position('acme/two'), position('acme/three')]
const routing = { zdr: false, dataCollection: 'allow', requireParameters: true }

function renderPanel(props: Partial<Parameters<typeof ChainModelsPanel>[0]> = {}) {
  const onChange = vi.fn()
  const onAdd = vi.fn()
  const { unmount } = render(
    <QueryClientProvider client={new QueryClient({ defaultOptions: { queries: { retry: false } } })}>
      <ChainModelsPanel positions={chain} models={models} service="openrouter" routing={routing} onChange={onChange} onAdd={onAdd} {...props} />
    </QueryClientProvider>,
  )
  return { onChange, onAdd, unmount }
}

beforeAll(async () => {
  await i18n.changeLanguage('it')
})

beforeEach(() => {
  // @dnd-kit's keyboard sensor orders the rows by their rect: jsdom has none, so the top follows the DOM order
  vi.spyOn(HTMLElement.prototype, 'getBoundingClientRect').mockImplementation(function (this: HTMLElement) {
    const index = Array.from(document.querySelectorAll('li')).indexOf(this as HTMLLIElement)
    const top = index === -1 ? 0 : index * ROW_HEIGHT
    return { width: 400, height: ROW_HEIGHT, top, bottom: top + ROW_HEIGHT, left: 0, right: 400, x: 0, y: top, toJSON: () => ({}) } as DOMRect
  })
})

afterEach(() => vi.restoreAllMocks())

describe('ChainModelsPanel', () => {
  it('lists the positions in order: the first is the main model, the others are the reserves', () => {
    renderPanel()

    expect(screen.getByText(texts.main)).toBeTruthy()
    expect(screen.getByText('Riserva 1')).toBeTruthy()
    expect(screen.getByText('Riserva 2')).toBeTruthy()
    expect(screen.getByText('3 di 5')).toBeTruthy()
  })

  it('reorders from the keyboard, each model keeping its own settings', async () => {
    const { onChange } = renderPanel()

    const [, secondHandle] = screen.getAllByRole('button', { name: texts.dragHandle })
    secondHandle.focus()
    fireEvent.keyDown(secondHandle, { code: 'Space' })
    await new Promise((resolve) => setTimeout(resolve, 0))
    fireEvent.keyDown(document, { code: 'ArrowUp' })
    fireEvent.keyDown(document, { code: 'Space' })

    expect(onChange).toHaveBeenCalledWith([chain[1], chain[0], chain[2]])
  })

  it('shows the level only for a model that declares levels', () => {
    renderPanel()

    expect(screen.getByRole('combobox', { name: 'Livello di ragionamento di Acme One' })).toBeTruthy()
    expect(screen.queryByRole('combobox', { name: 'Livello di ragionamento di Acme Two' })).toBeNull()
  })

  it('names the default when a direct model has levels but no default level and none is saved', () => {
    const direct = { ...model('acme/direct', 'Direct', ['low', 'high']), reasoning_default: null }
    renderPanel({ positions: [position('acme/direct')], models: { 'acme/direct': direct }, service: 'anthropic' })

    expect(screen.getByRole('combobox', { name: 'Livello di ragionamento di Acme Direct' }).textContent).toContain(texts.levelPlaceholder)
  })

  it('shows the provider choice only with OpenRouter, and changes it from the grid of the row', async () => {
    const { unmount, onChange } = renderPanel()
    expect(screen.getAllByRole('button', { name: /^Fornitore di/ })).toHaveLength(3)

    fireEvent.click(screen.getByRole('button', { name: 'Fornitore di Acme Two' }))
    fireEvent.click(await screen.findByRole('button', { name: 'pick first provider' }))
    expect(onChange).toHaveBeenCalledWith([chain[0], { ...chain[1], preferred_provider: 'fast' }, chain[2]])
    unmount()

    renderPanel({ service: 'anthropic' })
    expect(screen.queryAllByRole('button', { name: /^Fornitore di/ })).toHaveLength(0)
  })

  it('removes a position, but not the last one', () => {
    const { onChange } = renderPanel()
    fireEvent.click(screen.getByRole('button', { name: 'Togli Acme Two dalla catena' }))
    expect(onChange).toHaveBeenCalledWith([chain[0], chain[2]])
  })

  it('disables the removal of the last position', () => {
    renderPanel({ positions: [chain[0]] })
    expect((screen.getByRole('button', { name: 'Togli Acme One dalla catena' }) as HTMLButtonElement).disabled).toBe(true)
  })

  it('asks the page to add a model', () => {
    const { onAdd } = renderPanel()
    fireEvent.click(screen.getByRole('button', { name: texts.add }))
    expect(onAdd).toHaveBeenCalledTimes(1)
  })

  it('disables the add button when the chain is full', () => {
    renderPanel({ max: 3 })
    expect((screen.getByRole('button', { name: texts.add }) as HTMLButtonElement).disabled).toBe(true)
    expect(screen.getByText('Hai raggiunto il massimo di 3 modelli.')).toBeTruthy()
  })

  it('shows the refusals of the server next to the position they are about', () => {
    renderPanel({ errors: { 1: { model_id: 'Questo modello è già nella catena.' } }, generalError: 'Troppo lungo' })

    expect(screen.getByText('Questo modello è già nella catena.')).toBeTruthy()
    expect(screen.getByText('Troppo lungo')).toBeTruthy()
  })
})
