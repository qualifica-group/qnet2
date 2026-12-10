import { describe, expect, it, vi } from 'vitest'
import { act, renderHook, waitFor } from '@testing-library/react'
import { QueryClient, QueryClientProvider } from '@tanstack/react-query'
import type { ReactNode } from 'react'
import { useSaveUserRestrictions, useUserRestrictions } from '@/features/ai-assistant-restrictions/hooks'

const fetchUsersMock = vi.fn()
const saveUsersMock = vi.fn()
vi.mock('@/features/ai-assistant-restrictions/api', () => ({
  fetchUserRestrictions: () => fetchUsersMock(),
  saveUserRestrictions: () => saveUsersMock(),
}))

/** Spec 0457: a list asked before a save and answered after it must not replace what the save answered. */
describe('useSaveUserRestrictions', () => {
  it('keeps the saved list when an older read answers later', async () => {
    const before = { items: [] }
    const saved = { items: [{ id: 1 }] }
    let answerOldRead: (list: unknown) => void = () => {}
    fetchUsersMock.mockResolvedValueOnce(before).mockReturnValueOnce(new Promise((resolve) => { answerOldRead = resolve }))
    saveUsersMock.mockResolvedValue(saved)
    const client = new QueryClient({ defaultOptions: { queries: { retry: false } } })
    const wrapper = ({ children }: { children: ReactNode }) => <QueryClientProvider client={client}>{children}</QueryClientProvider>
    const { result } = renderHook(() => ({ list: useUserRestrictions(), save: useSaveUserRestrictions() }), { wrapper })
    await waitFor(() => expect(result.current.list.data).toEqual(before))

    act(() => void result.current.list.refetch())
    await act(() => result.current.save.mutateAsync({ items: [] }))
    await act(async () => answerOldRead(before))

    expect(client.getQueryData(['ai-assistant-restrictions', 'users'])).toEqual(saved)
    await waitFor(() => expect(result.current.list.data).toEqual(saved))
  })
})
