import { beforeEach, describe, expect, it, vi } from 'vitest'
import type { ReactNode } from 'react'
import { fireEvent, render, screen, waitFor, within } from '@testing-library/react'
import { QueryClient, QueryClientProvider } from '@tanstack/react-query'
import i18n from '@/i18n'
import { EmptyScreenSection } from '@/features/ai-assistant-settings/sections/empty-screen/empty-screen-section'
import type { EmptyScreenSectionData } from '@/features/ai-assistant-settings/sections/empty-screen/types'
import type { AiAssistantSettings } from '@/features/ai-assistant-settings/types'

/** Ticket 10: the section edits text and three suggestions per language and saves itself with PUT .../empty_screen. */

const updateSectionMock = vi.fn()

vi.mock('@/features/ai-assistant-settings/api', () => ({
  updateAiAssistantSettingsSection: (section: string, payload: unknown) => updateSectionMock(section, payload),
}))

const DATA: EmptyScreenSectionData = {
  it: { text: 'Chiedimi di leggere i dati', suggestions: ['Leggi A', 'Scrivi B', 'Guida C'] },
  en: { text: 'Ask me to read data', suggestions: ['Read A', 'Write B', 'Guide C'] },
}

function wrapper({ children }: { children: ReactNode }) {
  const client = new QueryClient({ defaultOptions: { queries: { retry: false }, mutations: { retry: false } } })
  return <QueryClientProvider client={client}>{children}</QueryClientProvider>
}

function save() {
  fireEvent.click(within(screen.getByRole('region', { name: 'Empty screen' })).getByRole('button', { name: 'Save' }))
}

describe('EmptyScreenSection', () => {
  beforeEach(async () => {
    await i18n.changeLanguage('en')
    vi.clearAllMocks()
    updateSectionMock.mockImplementation(
      async (_section: string, payload: EmptyScreenSectionData) =>
        ({ sections: { empty_screen: payload }, updated_at: null, updated_by: null }) as unknown as AiAssistantSettings,
    )
  })

  it('shows the text and three suggestions of each language', () => {
    render(<EmptyScreenSection data={DATA} />, { wrapper })

    expect(screen.getAllByRole('textbox')).toHaveLength(8)
    expect(screen.getByDisplayValue('Chiedimi di leggere i dati')).toBeInTheDocument()
    expect(screen.getByDisplayValue('Guide C')).toBeInTheDocument()
  })

  it('saves the edited values of both languages in one request to the empty_screen section', async () => {
    render(<EmptyScreenSection data={DATA} />, { wrapper })

    fireEvent.change(screen.getByDisplayValue('Scrivi B'), { target: { value: 'Cambia B' } })
    save()

    await waitFor(() => expect(updateSectionMock).toHaveBeenCalledTimes(1))
    expect(updateSectionMock).toHaveBeenCalledWith('empty_screen', {
      ...DATA,
      it: { ...DATA.it, suggestions: ['Leggi A', 'Cambia B', 'Guida C'] },
    })
  })

  it('does not save an empty suggestion and says why', async () => {
    render(<EmptyScreenSection data={DATA} />, { wrapper })

    fireEvent.change(screen.getByDisplayValue('Read A'), { target: { value: '  ' } })
    save()

    expect(await screen.findByText('Required field.')).toBeInTheDocument()
    expect(updateSectionMock).not.toHaveBeenCalled()
  })

  it('does not save a text over the limit', async () => {
    render(<EmptyScreenSection data={DATA} />, { wrapper })

    fireEvent.change(screen.getByDisplayValue('Chiedimi di leggere i dati'), { target: { value: 'x'.repeat(601) } })
    save()

    expect(await screen.findByText('At most 600 characters.')).toBeInTheDocument()
    expect(updateSectionMock).not.toHaveBeenCalled()
  })
})
