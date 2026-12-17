import { beforeAll, beforeEach, describe, expect, it, vi } from 'vitest'
import { render, screen, within } from '@testing-library/react'
import { QueryClient, QueryClientProvider } from '@tanstack/react-query'
import i18n from '@/i18n'
import { NotesDialog } from '@/features/notes/notes-dialog'
import { fetchNoteSubject } from '@/features/notes/api'

/**
 * Spec 0466: the notes dialog shows the card of the record it is open on,
 * above the thread (AC-004). The thread itself is stubbed: its behavior is
 * covered by `notes-section*.test.tsx`.
 */

vi.mock('@/features/notes/api', () => ({
  fetchNoteSubject: vi.fn(),
}))

vi.mock('@/features/notes/notes-section', () => ({
  NotesSection: () => <div>notes-thread</div>,
}))

const fetchNoteSubjectMock = vi.mocked(fetchNoteSubject)

function renderDialog(props: { entityId?: number | null; lockedQuoteId?: number | null } = {}) {
  const queryClient = new QueryClient({ defaultOptions: { queries: { retry: false } } })

  return render(
    <QueryClientProvider client={queryClient}>
      <NotesDialog
        entityType="tasks"
        entityId={props.entityId === undefined ? 7 : props.entityId}
        lockedQuoteId={props.lockedQuoteId}
        onOpenChange={() => {}}
      />
    </QueryClientProvider>,
  )
}

describe('NotesDialog record card (spec 0466)', () => {
  beforeAll(async () => {
    await i18n.changeLanguage('it')
  })

  beforeEach(() => {
    fetchNoteSubjectMock.mockReset()
  })

  it('AC-004 shows the record title and its translated facts above the thread', async () => {
    fetchNoteSubjectMock.mockResolvedValue({
      title: 'Richiamare il cliente',
      fields: [
        { key: 'status', value: 'Da fare' },
        { key: 'due_date', value: '2027-01-15' },
        { key: 'registry', value: 'ACME srl' },
        { key: 'referent', value: 'Mario Rossi' },
        { key: 'referent_phone', value: '+39 333 111' },
      ],
    })

    renderDialog()

    const card = await screen.findByRole('region', { name: 'Record su cui stai scrivendo' })
    expect(within(card).getByText('Richiamare il cliente')).toBeInTheDocument()
    expect(within(card).getByTitle('Stato')).toHaveTextContent('Da fare')
    expect(within(card).getByText('Anagrafica')).toBeInTheDocument()
    expect(within(card).getByText('ACME srl')).toBeInTheDocument()
    expect(within(card).getByText('Referente')).toBeInTheDocument()
    expect(within(card).getByText('Tel. referente')).toBeInTheDocument()
    expect(within(card).getByText('Task')).toBeInTheDocument()
    expect(within(card).getByRole('link', { name: '+39 333 111' })).toHaveAttribute('href', 'tel:+39333111')
    expect(within(card).getByText('Scadenza')).toBeInTheDocument()
    expect(within(card).queryByText('2027-01-15')).not.toBeInTheDocument()
    expect(screen.getByText('notes-thread')).toBeInTheDocument()
    expect(fetchNoteSubjectMock).toHaveBeenCalledWith('tasks', 7, null)
  })

  it('asks for the card of the offer the dialog is locked on', async () => {
    fetchNoteSubjectMock.mockResolvedValue({ title: 'Formazione 2027', fields: [] })

    renderDialog({ lockedQuoteId: 42 })

    await screen.findByText('Formazione 2027')
    expect(fetchNoteSubjectMock).toHaveBeenCalledWith('tasks', 7, 42)
  })

  it('AC-004 on error the card disappears and the thread stays usable', async () => {
    fetchNoteSubjectMock.mockRejectedValue(new Error('boom'))

    renderDialog()

    expect(await screen.findByText('notes-thread')).toBeInTheDocument()
    await vi.waitFor(() => expect(document.querySelector('[aria-busy="true"]')).toBeNull())
    expect(screen.queryByRole('region', { name: 'Record su cui stai scrivendo' })).not.toBeInTheDocument()
    expect(screen.getByText('notes-thread')).toBeInTheDocument()
  })

  it('does not ask for a card while the dialog is closed', () => {
    renderDialog({ entityId: null })

    expect(fetchNoteSubjectMock).not.toHaveBeenCalled()
  })
})
