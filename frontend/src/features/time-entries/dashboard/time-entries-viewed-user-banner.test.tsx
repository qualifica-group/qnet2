import { beforeAll, beforeEach, describe, expect, it, vi } from 'vitest'
import type { ReactNode } from 'react'
import { fireEvent, render, screen } from '@testing-library/react'
import { QueryClient, QueryClientProvider } from '@tanstack/react-query'
import i18n from '@/i18n'
import { TimeEntriesViewedUserBanner } from '@/features/time-entries/dashboard/time-entries-viewed-user-banner'

const fetchForSelectMock = vi.fn()
vi.mock('@/features/for-select/api', async () => {
  const actual = await vi.importActual<typeof import('@/features/for-select/api')>('@/features/for-select/api')
  return { ...actual, fetchForSelect: (resource: string, params: unknown) => fetchForSelectMock(resource, params) }
})

function wrapper() {
  const client = new QueryClient({ defaultOptions: { queries: { retry: false } } })
  return ({ children }: { children: ReactNode }) => <QueryClientProvider client={client}>{children}</QueryClientProvider>
}

beforeAll(async () => {
  await i18n.changeLanguage('it')
})

beforeEach(() => {
  fetchForSelectMock.mockReset()
})

describe('TimeEntriesViewedUserBanner (user request 2026-12-15)', () => {
  // REQUIREMENT CHANGED (user request 2026-12-16): the band became a card with
  // the details as chips and a way back to the team view next to the own one.
  it('names the member picked in the team tree with their details and both ways back', () => {
    const onBackToOwn = vi.fn()
    const onBackToTeam = vi.fn()
    render(
      <TimeEntriesViewedUserBanner
        userId={7}
        name="Giulia Verdi"
        details={['Consulente', 'Napoli']}
        onBackToTeam={onBackToTeam}
        onBackToOwn={onBackToOwn}
      />,
      { wrapper: wrapper() },
    )

    const banner = screen.getByRole('status')
    expect(banner).toHaveTextContent(i18n.t('timeEntries.view.viewingOther'))
    expect(banner).toHaveTextContent('Giulia Verdi')
    expect(screen.getByText('Consulente')).toBeInTheDocument()
    expect(screen.getByText('Napoli')).toBeInTheDocument()
    expect(fetchForSelectMock).not.toHaveBeenCalled()

    fireEvent.click(screen.getByRole('button', { name: i18n.t('timeEntries.view.backToTeam') }))
    expect(onBackToTeam).toHaveBeenCalledTimes(1)
    fireEvent.click(screen.getByRole('button', { name: i18n.t('timeEntries.view.backToOwn') }))
    expect(onBackToOwn).toHaveBeenCalledTimes(1)
  })

  it('names the way back after the full structure', () => {
    render(<TimeEntriesViewedUserBanner userId={7} name="Giulia Verdi" isFullList onBackToTeam={vi.fn()} onBackToOwn={vi.fn()} />, {
      wrapper: wrapper(),
    })

    expect(screen.getByRole('button', { name: i18n.t('timeEntries.view.backToFullStructure') })).toBeInTheDocument()
    expect(screen.queryByRole('button', { name: i18n.t('timeEntries.view.backToTeam') })).not.toBeInTheDocument()
  })

  it('resolves the name of a person chosen with the Utente filter', async () => {
    fetchForSelectMock.mockResolvedValue({
      items: [{ id: 9, label: 'Marco Bianchi' }],
      pagination: { offset: 0, limit: 25, total: 1 },
      export_link: null,
    })
    render(<TimeEntriesViewedUserBanner userId={9} onBackToOwn={vi.fn()} />, { wrapper: wrapper() })

    expect(await screen.findByText('Marco Bianchi')).toBeInTheDocument()
    expect(fetchForSelectMock).toHaveBeenCalledWith('users', expect.anything())
    // The Utente filter has no team view to go back to.
    expect(screen.queryByRole('button', { name: i18n.t('timeEntries.view.backToTeam') })).not.toBeInTheDocument()
  })
})
