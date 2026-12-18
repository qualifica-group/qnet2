import { beforeAll, beforeEach, describe, expect, it, vi } from 'vitest'
import type { ReactNode } from 'react'
import { fireEvent, render, screen, waitFor } from '@testing-library/react'
import { QueryClient, QueryClientProvider } from '@tanstack/react-query'
import i18n from '@/i18n'
import { TooltipProvider } from '@/components/ui/tooltip'
import { TimeEntryDayNote } from '@/features/time-entries/days/time-entry-day-note'

const saveTimeEntryDayNoteMock = vi.fn()

vi.mock('@/features/time-entries/api', () => ({
  saveTimeEntryDayNote: (...args: unknown[]) => saveTimeEntryDayNoteMock(...args),
}))

function wrapper() {
  const client = new QueryClient({ defaultOptions: { queries: { retry: false } } })
  return ({ children }: { children: ReactNode }) => (
    <QueryClientProvider client={client}>
      <TooltipProvider>{children}</TooltipProvider>
    </QueryClientProvider>
  )
}

function renderNote(props: Partial<React.ComponentProps<typeof TimeEntryDayNote>> = {}) {
  const Wrapper = wrapper()
  return render(
    <Wrapper>
      <TimeEntryDayNote canWrite date="2026-09-14" note={null} {...props} />
    </Wrapper>,
  )
}

/** Opens the note popover from its button. */
function openNote(name: string) {
  fireEvent.click(screen.getByRole('button', { name }))
}

beforeAll(async () => {
  await i18n.changeLanguage('en')
})

beforeEach(() => {
  saveTimeEntryDayNoteMock.mockReset()
  saveTimeEntryDayNoteMock.mockResolvedValue({ date: '2026-09-14', note: 'Updated' })
})

// REQUIREMENT CHANGED (user request 2026-12-14): the day note is an icon button in the day header that opens a
// popover, instead of an inline click-to-edit block; it still saves only a changed (trimmed) value.
describe('TimeEntryDayNote (AC-036)', () => {
  it('renders nothing when read-only and empty', () => {
    const { container } = renderNote({ canWrite: false })

    expect(container).toBeEmptyDOMElement()
  })

  it('names the empty, writable note button with the "add a note" phrase', () => {
    renderNote()

    expect(screen.getByRole('button', { name: 'Add a note for this day' })).toBeInTheDocument()
  })

  it('shows the note read-only in the popover, with no way to edit it, when canWrite is false', () => {
    renderNote({ canWrite: false, note: 'Existing note' })

    openNote('Day note')

    expect(screen.getByText('Existing note')).toBeInTheDocument()
    expect(screen.queryByRole('textbox')).not.toBeInTheDocument()
  })

  it('saves on close only when the trimmed value changed, forwarding the selected user id', async () => {
    renderNote({ note: 'Existing note', selectedUserId: 7 })

    openNote('Day note')
    fireEvent.change(screen.getByRole('textbox', { name: 'Day note' }), { target: { value: 'Existing note, edited' } })
    fireEvent.keyDown(screen.getByRole('textbox', { name: 'Day note' }), { key: 'Escape' })

    await waitFor(() =>
      expect(saveTimeEntryDayNoteMock).toHaveBeenCalledWith({
        user_id: 7,
        date: '2026-09-14',
        note: 'Existing note, edited',
      }),
    )
  })

  it('does not call the API when the value is unchanged (trimmed)', async () => {
    renderNote({ note: 'Existing note' })

    openNote('Day note')
    fireEvent.change(screen.getByRole('textbox', { name: 'Day note' }), { target: { value: '  Existing note  ' } })
    fireEvent.keyDown(screen.getByRole('textbox', { name: 'Day note' }), { key: 'Escape' })

    await waitFor(() => expect(screen.queryByRole('textbox')).not.toBeInTheDocument())
    expect(saveTimeEntryDayNoteMock).not.toHaveBeenCalled()
  })
})
