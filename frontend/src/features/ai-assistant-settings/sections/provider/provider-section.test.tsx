import { beforeAll, beforeEach, describe, expect, it, vi } from 'vitest'
import { fireEvent, render, screen, waitFor } from '@testing-library/react'
import i18n from '@/i18n'
import type { CatalogProvidersResponse, ModelProvider } from '@/features/ai-assistant-settings/contracts'
import { ProviderSection } from '@/features/ai-assistant-settings/sections/provider/provider-section'
import type { ProviderSectionData } from '@/features/ai-assistant-settings/sections/provider/types'

const catalogState = vi.hoisted(() => ({ value: { data: undefined, isLoading: false, isError: false } as Record<string, unknown> }))
const catalogCall = vi.hoisted(() => vi.fn())
const mutate = vi.hoisted(() => vi.fn())

vi.mock('@/features/ai-assistant-settings/hooks', () => ({
  useProviderCatalog: (...args: unknown[]) => {
    catalogCall(...args)
    return catalogState.value
  },
  useUpdateAiAssistantSettingsSection: () => ({ mutate, isPending: false }),
}))

// The grid has its own test: here it is a button per provider plus the "fastest" choice.
vi.mock('@/features/ai-assistant-settings/provider-grid', () => ({
  ProviderGrid: ({ providers, preferred, onChange }: { providers: ModelProvider[]; preferred: string | null; onChange: (tag: string | null) => void }) => (
    <div>
      <p>preferred: {preferred ?? 'fastest'}</p>
      <button type="button" onClick={() => onChange(null)}>fastest</button>
      {providers.map((p) => (
        <button key={p.tag} type="button" onClick={() => onChange(p.tag)}>{p.tag}</button>
      ))}
    </div>
  ),
}))

const prices = { input: '0.3', output: '1.2', cache_read: null, cache_write: null, reasoning: null }
const fast: ModelProvider = { name: 'Fast Inc', tag: 'fast', latency_ms: 420, throughput_tps: 88.5, uptime_pct: 99.5, quantization: 'fp8', zdr: true, prices }
const answer: CatalogProvidersResponse = { items: [fast], speed: 'available' }
const saved: ProviderSectionData = { preferred_provider: null, service: 'openrouter', model_id: 'acme/text-pro', zdr: true, data_collection: 'deny' }

beforeAll(async () => {
  await i18n.changeLanguage('en')
})

beforeEach(() => {
  catalogState.value = { data: answer, isLoading: false, isError: false }
  catalogCall.mockClear()
  mutate.mockClear()
})

describe('ProviderSection', () => {
  it('asks for the providers of the saved model with the saved criteria and shows the grid', () => {
    render(<ProviderSection data={saved} />)

    expect(catalogCall).toHaveBeenCalledWith('acme/text-pro', true, 'deny', true)
    expect(screen.getByText('preferred: fastest')).toBeInTheDocument()
  })

  it('saves only the picked provider tag, and null for the fastest', async () => {
    render(<ProviderSection data={{ ...saved, preferred_provider: 'fast' }} />)

    fireEvent.click(screen.getByRole('button', { name: 'fastest' }))
    fireEvent.click(screen.getByRole('button', { name: 'Save' }))
    await waitFor(() => expect(mutate).toHaveBeenCalledTimes(1))
    expect(mutate.mock.calls[0][0]).toEqual({ preferred_provider: null })
  })

  it('shows a fixed text while loading is over and the list failed', () => {
    catalogState.value = { data: undefined, isLoading: false, isError: true }
    render(<ProviderSection data={saved} />)

    expect(screen.getByRole('alert')).toHaveTextContent('The providers could not be loaded.')
  })

  it('does not ask OpenRouter when another service is active', () => {
    render(<ProviderSection data={{ ...saved, service: 'anthropic' }} />)

    expect(catalogCall).toHaveBeenCalledWith('acme/text-pro', true, 'deny', false)
    expect(screen.getByText('Provider choice is available only with OpenRouter.')).toBeInTheDocument()
  })
})
