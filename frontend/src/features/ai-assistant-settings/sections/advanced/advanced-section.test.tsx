import { beforeAll, beforeEach, describe, expect, it, vi } from 'vitest'
import type { ReactNode } from 'react'
import { fireEvent, render, screen, waitFor } from '@testing-library/react'
import { QueryClient, QueryClientProvider } from '@tanstack/react-query'
import { AxiosError } from 'axios'
import i18n from '@/i18n'
import { aiAssistantAdvanced as en } from '@/i18n/locales/en-ai-assistant-advanced'
import { AdvancedSection } from '@/features/ai-assistant-settings/sections/advanced/advanced-section'
import type { AdvancedSectionData } from '@/features/ai-assistant-settings/sections/advanced/types'

const updateSectionMock = vi.fn()

vi.mock('@/features/ai-assistant-settings/api', () => ({
  updateAiAssistantSettingsSection: (section: string, payload: unknown) => updateSectionMock(section, payload),
}))

const data: AdvancedSectionData = {
  parameters: [
    { name: 'agent.max_turn_seconds', type: 'int', default: 600, min: 30, max: 1500, unit: 'seconds', group: 'turn', value: 600 },
  ],
  surfaces: { floating_enabled: false, page_enabled: false },
}

function renderSection() {
  const client = new QueryClient({ defaultOptions: { queries: { retry: false }, mutations: { retry: false } } })
  const wrapper = ({ children }: { children: ReactNode }) => <QueryClientProvider client={client}>{children}</QueryClientProvider>
  return render(<AdvancedSection data={data} />, { wrapper })
}

describe('AdvancedSection', () => {
  beforeAll(async () => {
    i18n.addResourceBundle('en', 'aiAssistantAdvanced', en, true, true)
    await i18n.changeLanguage('en')
  })

  beforeEach(() => {
    updateSectionMock.mockReset()
  })

  it('saves the changed parameters together with the two switches in one request', async () => {
    updateSectionMock.mockResolvedValue({ sections: {} })
    renderSection()

    fireEvent.click(screen.getByRole('switch', { name: 'Assistant page' }))
    fireEvent.change(screen.getByLabelText('Maximum turn duration'), { target: { value: '300' } })
    fireEvent.click(screen.getByRole('button', { name: 'Save' }))

    await waitFor(() =>
      expect(updateSectionMock).toHaveBeenCalledWith('advanced', {
        parameters: { 'agent.max_turn_seconds': 300 },
        floating_enabled: false,
        page_enabled: true,
      }),
    )
  })

  it('shows the text the server gave under the parameter and the one of the queue', async () => {
    const error = new AxiosError('failed')
    error.response = {
      status: 422,
      data: { errors: { 'agent.max_turn_seconds': ['Too long for the queue.'], queue: ['Queue timeout too high.'] } },
    } as AxiosError['response']
    updateSectionMock.mockRejectedValue(error)
    renderSection()

    fireEvent.change(screen.getByLabelText('Maximum turn duration'), { target: { value: '1400' } })
    fireEvent.click(screen.getByRole('button', { name: 'Save' }))


    expect(await screen.findByText('Too long for the queue.')).toBeInTheDocument()
    expect(screen.getByText('Queue timeout too high.')).toHaveAttribute('role', 'alert')
    expect(screen.getByText('Too long for the queue.')).toHaveAttribute('role', 'alert')
  })
})
