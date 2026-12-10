import { describe, expect, it, vi } from 'vitest'
import { act, renderHook, waitFor } from '@testing-library/react'
import { QueryClient, QueryClientProvider } from '@tanstack/react-query'
import type { ReactNode } from 'react'
import { serviceCatalogKey } from '@/features/ai-assistant-settings/catalog/catalog-api'
import { useApplyServiceKey, useUpdateAiAssistantSettingsSection } from '@/features/ai-assistant-settings/hooks'

const updateMock = vi.fn()
const applyMock = vi.fn()
vi.mock('@/features/ai-assistant-settings/api', () => ({
  fetchAiAssistantSettings: vi.fn(),
  fetchProviderCatalog: vi.fn(),
  applyServiceKey: (service: string, apiKey: string) => applyMock(service, apiKey),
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

  it('sends the saves one after the other, whatever the section, and keeps the second pending while it waits', async () => {
    const client = new QueryClient()
    const wrapper = ({ children }: { children: ReactNode }) => <QueryClientProvider client={client}>{children}</QueryClientProvider>
    const { result } = renderHook(() => ({ routing: useUpdateAiAssistantSettingsSection('routing'), service: useApplyServiceKey('anthropic') }), { wrapper })
    let finishFirst: (value: object) => void = () => {}
    updateMock.mockReset()
    updateMock.mockReturnValueOnce(new Promise((resolve) => (finishFirst = resolve)))
    applyMock.mockResolvedValue({ sections: {} })

    act(() => {
      result.current.routing.mutate({})
      result.current.service.mutate('key')
    })

    await waitFor(() => expect(updateMock).toHaveBeenCalledTimes(1))
    expect(applyMock).not.toHaveBeenCalled()
    expect(result.current.service.isPending).toBe(true)

    await act(async () => finishFirst({ sections: {} }))
    await waitFor(() => expect(applyMock).toHaveBeenCalledTimes(1))
    await waitFor(() => expect(result.current.service.isSuccess).toBe(true))
  })
})
