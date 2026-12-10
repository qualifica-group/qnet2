import { describe, expect, it, vi } from 'vitest'
import { renderHook, waitFor } from '@testing-library/react'
import { QueryClient, QueryClientProvider } from '@tanstack/react-query'
import type { ReactNode } from 'react'
import { serviceCatalogKey } from '@/features/ai-assistant-settings/catalog/catalog-api'
import { useUpdateAiAssistantSettingsSection } from '@/features/ai-assistant-settings/hooks'

const updateMock = vi.fn()
vi.mock('@/features/ai-assistant-settings/api', () => ({
  fetchAiAssistantSettings: vi.fn(),
  fetchProviderCatalog: vi.fn(),
  updateAiAssistantSettingsSection: (section: string, payload: object) => updateMock(section, payload),
}))

function run(section: 'service' | 'chain') {
  const client = new QueryClient()
  client.setQueryData(serviceCatalogKey('anthropic'), { models: [], families: [] })
  const wrapper = ({ children }: { children: ReactNode }) => <QueryClientProvider client={client}>{children}</QueryClientProvider>
  const { result } = renderHook(() => useUpdateAiAssistantSettingsSection(section), { wrapper })
  updateMock.mockResolvedValue({ sections: {} })
  result.current.mutate({})
  return { client, result }
}

describe('useUpdateAiAssistantSettingsSection', () => {
  it('marks every service catalog stale once the service section is saved (a new key lists other models)', async () => {
    const { client, result } = run('service')
    await waitFor(() => expect(result.current.isSuccess).toBe(true))

    expect(client.getQueryState(serviceCatalogKey('anthropic'))?.isInvalidated).toBe(true)
  })

  it('leaves the catalogs alone when another section is saved', async () => {
    const { client, result } = run('chain')
    await waitFor(() => expect(result.current.isSuccess).toBe(true))

    expect(client.getQueryState(serviceCatalogKey('anthropic'))?.isInvalidated).toBe(false)
  })
})
