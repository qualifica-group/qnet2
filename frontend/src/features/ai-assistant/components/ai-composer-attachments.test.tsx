import { beforeEach, describe, expect, it, vi } from 'vitest'
import { fireEvent, render, screen, waitFor } from '@testing-library/react'
import { useState } from 'react'
import { AiChatPanel } from '@/features/ai-assistant/components/ai-chat-panel'
import { AiMessageBubble } from '@/features/ai-assistant/components/ai-message-bubble'
import { AiSheetTruncationNotice } from '@/features/ai-assistant/components/ai-sheet-truncation-notice'
import { buildAiConfig, renderWithProviders } from '@/features/ai-assistant/components/ai-test-support'
import type { AiAssistantConfig } from '@/features/ai-assistant/types'

vi.mock('@/features/ai-assistant/api', () => ({
  AI_CONVERSATIONS_PAGE_SIZE: 30,
  fetchAiAssistantConfig: vi.fn(),
  fetchAiRestrictions: vi.fn(() => Promise.resolve({ forbidden: [] })),
  fetchAiConversation: vi.fn(),
  fetchAiConversations: vi.fn(),
  createAiConversation: vi.fn(),
  deleteAiConversation: vi.fn(),
  downloadAiAttachment: vi.fn(),
  sendAiMessage: vi.fn(),
  fetchAiTurn: vi.fn(),
}))
vi.mock('@/features/ai-assistant/hooks/use-ai-page-guide', () => ({
  useAiPageGuide: vi.fn(() => ({ locale: 'it', guideKey: 'general', guideText: 'GUIDE TEXT' })),
}))
vi.mock('@/features/for-select/api', () => ({ fetchForSelect: vi.fn() }))

import { fetchAiAssistantConfig } from '@/features/ai-assistant/api'

beforeEach(() => {
  vi.mocked(fetchAiAssistantConfig).mockReset()
})

function Harness({ config }: { config: AiAssistantConfig }) {
  vi.mocked(fetchAiAssistantConfig).mockResolvedValue(config)
  const [id, setId] = useState<number | null>(null)
  return <AiChatPanel variant="widget" conversationId={id} onConversationChange={setId} />
}

function configWith(limits: Record<string, unknown>): AiAssistantConfig {
  const base = buildAiConfig()
  return buildAiConfig({ limits: { ...base.limits, ...limits } })
}

async function renderComposer(config: AiAssistantConfig) {
  renderWithProviders(<Harness config={config} />)
  await screen.findByRole('textbox', { name: 'Scrivi un messaggio' })
}

const fileInput = () => document.querySelector('input[type="file"]') as HTMLInputElement
const SHEET_TYPES = {
  accepted_mimes: ['application/vnd.ms-excel', 'text/csv'],
  accepted_extensions: ['xlsx', 'xls', 'csv'],
}

describe('composer attachments by allowed type (ticket 20)', () => {
  it('offers the attach button for a text-only model, because sheets are always allowed', async () => {
    await renderComposer(configWith(SHEET_TYPES))

    expect(screen.getByRole('button', { name: 'Allega file' })).toBeInTheDocument()
  })

  it('builds the accept attribute from the allowed types', async () => {
    await renderComposer(configWith({ ...SHEET_TYPES, accepted_mimes: [...SHEET_TYPES.accepted_mimes, 'application/pdf'] }))

    expect(fileInput().accept).toBe('.xlsx,.xls,.csv,application/vnd.ms-excel,text/csv,application/pdf')
  })

  it('hides the button when no type is allowed', async () => {
    await renderComposer(configWith({ accepted_mimes: [], accepted_extensions: [] }))

    expect(screen.queryByRole('button', { name: 'Allega file' })).toBeNull()
    expect(fileInput()).toBeNull()
  })

  it('accepts a sheet whatever MIME the browser reports and refuses a PDF the model cannot read', async () => {
    await renderComposer(configWith(SHEET_TYPES))

    fireEvent.change(fileInput(), { target: { files: [new File(['a,b'], 'elenco.csv', { type: 'application/octet-stream' })] } })
    await waitFor(() => expect(screen.getByText('elenco.csv')).toBeInTheDocument())
    expect(screen.queryByRole('alert')).toBeNull()

    fireEvent.change(fileInput(), { target: { files: [new File(['x'], 'scheda.pdf', { type: 'application/pdf' })] } })
    expect(await screen.findByRole('alert')).toHaveTextContent('scheda.pdf')
  })

  it('warns that a sheet is read only in part, with the number of rows when known', async () => {
    await renderComposer(configWith({ ...SHEET_TYPES, sheet_max_rows: 200 }))
    expect(screen.queryByText(/righe in tutto/)).toBeNull()

    fireEvent.change(fileInput(), { target: { files: [new File(['a'], 'commesse.xlsx', { type: '' })] } })

    expect(await screen.findByText(/200 righe in tutto/)).toBeInTheDocument()
  })
})

describe('AiSheetTruncationNotice', () => {
  it('names the sheet and the rows read when it was cut', () => {
    render(<AiSheetTruncationNotice info={{ sheet: 'Commesse', rows_shown: 200, max_rows: 200, truncated: true }} />)

    expect(screen.getByRole('status')).toHaveTextContent('Il foglio «Commesse» è troppo lungo: l\'assistente ne ha letto solo le prime 200 righe.')
  })

  it('names the sheets cut by the row limit and the sheets it left out', () => {
    render(
      <AiSheetTruncationNotice
        info={{ sheet: 'Commesse, Clienti', rows_shown: 200, max_rows: 200, truncated: true, other_sheets: 2, truncated_sheets: ['Clienti'], unread_sheets: ['Archivio', 'Note'] }}
      />,
    )

    const notice = screen.getByRole('status')
    expect(notice).toHaveTextContent('Raggiunto il limite di 200 righe: del foglio «Clienti» l\'assistente ha letto solo le prime righe.')
    expect(notice).toHaveTextContent('Raggiunto il limite di 200 righe: l\'assistente non ha letto i fogli "Archivio", "Note".')
  })

  it('tells only the unread sheets when no sheet was cut', () => {
    render(<AiSheetTruncationNotice info={{ sheet: 'Commesse', rows_shown: 200, max_rows: 200, truncated: false, other_sheets: 1, truncated_sheets: [], unread_sheets: ['Archivio'] }} />)

    expect(screen.getByRole('status')).toHaveTextContent('l\'assistente non ha letto i fogli "Archivio"')
    expect(screen.queryByText(/ha letto solo le prime/)).toBeNull()
  })

  it('keeps the old text for a file saved when only the first sheet was read', () => {
    render(<AiSheetTruncationNotice info={{ sheet: 'Commesse', rows_shown: 5, max_rows: 200, truncated: false, other_sheets: 2 }} />)

    expect(screen.getByRole('status')).toHaveTextContent('Il file ha altri fogli: l\'assistente ha letto solo il primo, «Commesse».')
  })

  it('renders nothing when the sheet was read whole', () => {
    const { container } = render(<AiSheetTruncationNotice info={{ sheet: 'Commesse', rows_shown: 5, max_rows: 200, truncated: false }} />)

    expect(container).toBeEmptyDOMElement()
  })
})

describe('sheet notice on the message bubble', () => {
  const message = (sheet: { truncated: boolean }) => ({
    id: 5,
    role: 'user' as const,
    content: 'Controlla',
    mentions: [],
    attachments: [{ id: 9, original_name: 'commesse.xlsx', mime_type: 'application/zip', size: 10, sheet: { sheet: 'Commesse', rows_shown: 200, max_rows: 200, ...sheet } }],
    model: null,
    input_tokens: null,
    output_tokens: null,
    created_at: '2026-12-10T10:00:00Z',
  })

  it('tells the person that a sheet was cut, and says nothing when it was read whole', () => {
    const { unmount } = renderWithProviders(<ul><AiMessageBubble message={message({ truncated: true })} /></ul>)
    expect(screen.getByRole('status')).toHaveTextContent('Il foglio «Commesse» è troppo lungo')
    unmount()

    renderWithProviders(<ul><AiMessageBubble message={message({ truncated: false })} /></ul>)
    expect(screen.queryByRole('status')).toBeNull()
  })
})
