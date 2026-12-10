import { describe, expect, it, vi } from 'vitest'
import { act, renderHook, waitFor } from '@testing-library/react'
import { QueryClient, QueryClientProvider } from '@tanstack/react-query'
import type { ReactNode } from 'react'

vi.mock('@/features/ai-assistant/api', () => ({ confirmAiPreview: vi.fn(), cancelAiPreview: vi.fn(), fetchAiRestrictions: vi.fn() }))

import { confirmAiPreview, fetchAiRestrictions } from '@/features/ai-assistant/api'
import { useAiPreviewDecision } from '@/features/ai-assistant/hooks/use-ai-preview-decision'
import { useAiRestrictions } from '@/features/ai-assistant/hooks/use-ai-restrictions'

describe('useAiPreviewDecision', () => {
  it('reads the restrictions again when the confirmation answers a turn already closed, which is polled no more', async () => {
    vi.mocked(fetchAiRestrictions).mockResolvedValueOnce({ forbidden: [] }).mockResolvedValueOnce({ forbidden: ['update'] })
    vi.mocked(confirmAiPreview).mockResolvedValue({ id: 5, conversation_id: 1, status: 'completed' } as never)
    const client = new QueryClient({ defaultOptions: { queries: { retry: false } } })
    const wrapper = ({ children }: { children: ReactNode }) => <QueryClientProvider client={client}>{children}</QueryClientProvider>
    const { result } = renderHook(() => ({ decision: useAiPreviewDecision(1, 5, 'p1'), restrictions: useAiRestrictions() }), { wrapper })
    await waitFor(() => expect(result.current.restrictions.data).toEqual({ forbidden: [] }))

    act(() => result.current.decision.decide('confirm'))

    await waitFor(() => expect(result.current.restrictions.data).toEqual({ forbidden: ['update'] }))
  })
})
