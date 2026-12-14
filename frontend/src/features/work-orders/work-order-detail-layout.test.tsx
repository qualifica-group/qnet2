import { beforeAll, beforeEach, describe, expect, it, vi } from 'vitest'
import { render as rtlRender, screen, within } from '@testing-library/react'
import type { ReactElement, ReactNode } from 'react'
import { MemoryRouter } from 'react-router-dom'
import { QueryClient, QueryClientProvider } from '@tanstack/react-query'
import { ConfirmContext } from '@/components/confirm-dialog-context'
import i18n from '@/i18n'
import { WORKFLOW_STATUS_FIELDS } from '@/features/work-orders/work-order-workflow-fixtures'
import { WorkOrderDetailView } from '@/features/work-orders/work-order-detail'
import type { ApplicableAttributeSummary, WorkOrderDetailWithPermissions } from '@/features/work-orders/types'

/**
 * Spec 0331 AC-006/AC-007/AC-009: the work order card follows the shared
 * record skeleton, projects the offer's data read-only and, on a multi-offer
 * work order, drops the sections that need a single offer.
 */

function render(ui: ReactElement) {
  const client = new QueryClient({ defaultOptions: { queries: { retry: false } } })
  function Wrapper({ children }: { children: ReactNode }) {
    return (
      <MemoryRouter>
        <QueryClientProvider client={client}>
          <ConfirmContext.Provider value={() => Promise.resolve(true)}>{children}</ConfirmContext.Provider>
        </QueryClientProvider>
      </MemoryRouter>
    )
  }
  return rtlRender(ui, { wrapper: Wrapper })
}

vi.mock('@/features/modules/use-module-open-mode', () => ({ useModuleOpenMode: () => 'modal' }))

const canMock = vi.fn<(permission: string) => boolean>()
vi.mock('@/features/auth/use-abilities', () => ({
  useAbilities: () => ({ can: canMock, hasRole: () => false, roles: [], isLoading: false }),
}))
vi.mock('@/features/work-order-contract-data/work-order-contract-data-section', () => ({
  WorkOrderContractDataSection: () => <div>contract-data-section</div>,
}))
vi.mock('@/features/activity-log/activity-log-section', () => ({ ActivityLogSection: () => <div>activity</div> }))
vi.mock('@/features/notes/notes-section', () => ({ NotesSection: () => <div>notes-section</div> }))
vi.mock('@/features/attachments/documents-section', () => ({ DocumentsSection: () => <div>documents-section</div> }))
vi.mock('@/features/work-orders/task-board/work-order-task-board', () => ({
  WorkOrderTaskBoard: () => <div>task-board</div>,
}))
vi.mock('@/features/work-order-costs/work-order-costs-section', () => ({
  WorkOrderCostsSection: () => <div>costs-section</div>,
}))

function workOrder(overrides: Partial<WorkOrderDetailWithPermissions> = {}): WorkOrderDetailWithPermissions {
  return {
    id: 4,
    code: 'COM-0001',
    title: 'Installazione impianto',
    title_is_manual: true,
    type: 'processing',
    status: { value: 'to_plan', is_force_closed: false },
    completion_percentage: 0,
    is_force_closed: false,
    ...WORKFLOW_STATUS_FIELDS,
    force_close_reason: null,
    open_tasks_count: 0,
    callback_date: null,
    assignment_date: null,
    start_date: '2026-03-01',
    supervisors: [{ id: 21, name: 'Ada Alberti' }],
    participants: [],
    description: null,
    is_multi_quote: false,
    source_quotes: [],
    contract_number: 'QUO-0004',
    quote: { id: 4, code: 'QUO-0004', title: 'Fornitura annuale' },
    contract: { id: 9, code: 'QUO-0004', title: 'Fornitura annuale', expiry_date: '2027-03-31' },
    registry: { id: 1, name: 'Acme S.p.A.' },
    client_info: {
      legal_address: 'Via Roma 1 - 20100 Milano',
      vat_number: '01234567890',
      tax_code: null,
      tags: ['VIP'],
      emails: [],
      phones: [],
      referents: [{ id: 15, name: 'Mario Bianchi', referent_type: { id: 3, name: 'Amministratore' } }],
      commercial: { id: 30, name: 'Luca Verdi' },
      commercial_partner: { id: 31, name: 'Anna Partner' },
      sectors: ['EA 28 — Costruzioni'],
      comments: null,
    },
    source: { id: 4, name: 'Fiera' },
    product_lines: [],
    company: { id: 2, name: 'Acme Holding' },
    task_template: null,
    quote_lines: [],
    applicable_attributes: [],
    attribute_layout: null,
    locked_attributes: [],
    attribute_values: {},
    created_at: '2026-01-01T09:00:00Z',
    updated_at: '2026-02-15T14:30:00Z',
    permissions: {
      resource: { view: true, create: true, update: true, delete: true, export: true, import: true },
      fields: {},
      actions: { view_activity: false, view_costs: true, view_contract_data: true },
    },
    ...overrides,
  }
}

beforeAll(async () => {
  await i18n.changeLanguage('en')
})

beforeEach(() => {
  canMock.mockReset()
  canMock.mockImplementation((): boolean => true)
})

const SITE_ACCESS_ATTRIBUTE: ApplicableAttributeSummary = {
  id: 1,
  code: 'site_access',
  name: 'Site access',
  type: 'text',
  description: null,
  help_text: null,
  placeholder: null,
  icon: null,
  config: null,
  relation_target: null,
  is_required: false,
  is_synced: false,
  sort_order: 0,
  options: [],
}

/** The column a section heading sits in: the parent of its `<section>`. */
function columnOf(title: RegExp): HTMLElement | null {
  return screen.getByRole('heading', { level: 3, name: title }).closest('section')?.parentElement ?? null
}

/** Section titles of one column, in order. */
function columnTitles(column: HTMLElement | null): string[] {
  return Array.from(column?.querySelectorAll(':scope > section h3') ?? []).map((heading) => heading.textContent?.toLowerCase() ?? '')
}

function sectionTitles(): string[] {
  return screen.getAllByRole('heading', { level: 3 }).map((heading) => heading.textContent?.toLowerCase() ?? '')
}

describe('WorkOrderDetailView — record skeleton layout (spec 0331)', () => {
  // REQUIREMENT CHANGED (user directives 2026-11-16): the Info tab follows the legacy "Info" layout.
  // REQUIREMENT CHANGED (user directive 2026-11-27): "Avanzamento commessa" takes the place of "Stato lavorazione".
  // REQUIREMENT CHANGED (user directive 2026-11-27): "Team" left the Info tab for the "..." menu action.
  it('renders the sections in the legacy order, left then right', () => {
    render(<WorkOrderDetailView workOrder={workOrder({ applicable_attributes: [SITE_ACCESS_ATTRIBUTE] })} />)

    const leftColumn = columnOf(/work order contract data/i)
    const rightColumn = columnOf(/company references/i)
    expect(rightColumn).not.toBe(leftColumn)
    expect(rightColumn?.parentElement).toBe(leftColumn?.parentElement)
    // REQUIREMENT CHANGED (spec 0459 D-4): "Storico stati" follows "Avanzamento commessa".
    expect(columnTitles(leftColumn)).toEqual(['client info', 'work order contract data', 'work order progress', 'status history'])
    // REQUIREMENT CHANGED (user decision 2026-11-27): the description callout heads the right column.
    expect(columnTitles(rightColumn).slice(0, 5)).toEqual([
      'description',
      'company references and business functions',
      // REQUIREMENT CHANGED (spec 0438): "Callback date" became "Dates", with the assignment date.
      'dates',
      'work order description',
      'additional information',
    ])
  })

  // REQUIREMENT CHANGED spec 0400 / user directives 2026-11-16: "Info cliente" replaces "Registry and contacts";
  // no Context (Source), Rewards, Document and payment or Task template on the commessa.
  it('projects the client info and drops context, rewards, document and payment', () => {
    render(<WorkOrderDetailView workOrder={workOrder()} />)

    expect(screen.getByText('Mario Bianchi')).toBeInTheDocument()
    expect(screen.getByText('Amministratore')).toBeInTheDocument()
    expect(screen.getByText('Luca Verdi')).toBeInTheDocument()
    expect(screen.queryByText('Fiera')).not.toBeInTheDocument()
    for (const dropped of ['context', 'rewards', 'document and payment']) {
      expect(sectionTitles()).not.toContain(dropped)
    }
  })

  // REQUIREMENT CHANGED (user decision 2026-11-27): the description is the yellow callout of the right column, no longer a row of the section.
  it('moves code, type and callback date to the work order description on the right, the description text on top', () => {
    render(
      <WorkOrderDetailView
        workOrder={workOrder({ callback_date: '2026-04-10', assignment_date: '2026-03-02', description: 'Testo libero' })}
      />,
    )

    const description = screen.getByRole('heading', { level: 3, name: /work order description/i }).closest('section') as HTMLElement
    expect(within(description).getByText('COM-0001')).toBeInTheDocument()
    expect(within(description).getByText('Processing')).toBeInTheDocument()
    expect(within(description).queryByText('Testo libero')).not.toBeInTheDocument()
    const callout = screen.getByRole('heading', { level: 3, name: 'Description' }).closest('section') as HTMLElement
    // User directive 2026-11-27: a long description scrolls past 100px instead of the shared callout's cap (REQUIREMENT CHANGED: was 300px).
    expect(within(callout).getByText('Testo libero')).toHaveClass('max-h-[100px]', 'overflow-y-auto')
    expect(within(callout).getByText('Testo libero')).not.toHaveClass('max-h-64')
    // User decision 2026-11-27: the callout heads the right column, above the company references.
    const company = screen.getByRole('heading', { level: 3, name: 'Company references and business functions' }).closest('section') as HTMLElement
    expect(callout.parentElement).toBe(company.parentElement)
    expect(callout.compareDocumentPosition(company) & Node.DOCUMENT_POSITION_FOLLOWING).toBeTruthy()
    expect(screen.queryByText('Work order notes')).not.toBeInTheDocument()
    // REQUIREMENT CHANGED (spec 0438): the "Dates" section holds the callback and the assignment date.
    const dates = screen.getByRole('heading', { level: 3, name: 'Dates' }).closest('section') as HTMLElement
    expect(within(dates).getByText('10/04/2026')).toBeInTheDocument()
    expect(within(dates).getByText('Assignment date')).toBeInTheDocument()
    expect(within(dates).getByText('02/03/2026')).toBeInTheDocument()
    // REQUIREMENT CHANGED (user directive 2026-11-16): "Dati commessa" merged into "Dati contrattuali commessa".
    const data = screen.getByRole('heading', { level: 3, name: /work order contract data/i }).closest('section') as HTMLElement
    // REQUIREMENT CHANGED (spec 0403): no work order title in the contract data.
    expect(within(data).queryByText('Installazione impianto')).not.toBeInTheDocument()
    expect(within(data).getByRole('link', { name: /QUO-0004/ })).toBeInTheDocument()
    expect(within(data).queryByText('COM-0001')).not.toBeInTheDocument()
    expect(sectionTitles()).not.toContain('work order data')
  })

  // REQUIREMENT CHANGED (user directive 2026-11-18): the client company under the title, not the "COM-..." code.
  it('shows the client company under the title, the code only when there is no client', () => {
    const subtitleOf = () =>
      screen.getByRole('heading', { level: 2, name: 'Installazione impianto' }).parentElement?.nextElementSibling
        ?.textContent

    const { unmount } = render(<WorkOrderDetailView workOrder={workOrder()} />)
    expect(subtitleOf()).toBe('Acme S.p.A.')
    unmount()

    render(<WorkOrderDetailView workOrder={workOrder({ registry: null })} />)
    expect(subtitleOf()).toBe('COM-0001')
  })

  // REQUIREMENT CHANGED (user directive 2026-11-27): the opportunity's product lines left the contract data.
  it('does not list the product lines in the contract data, even when the work order has some', () => {
    const productLine = { id: 1, business_function: { id: 10, name: 'Formazione' }, product_category: { id: 100, name: 'Corsi' } }
    render(<WorkOrderDetailView workOrder={workOrder({ product_lines: [productLine] })} />)

    const data = screen.getByRole('heading', { level: 3, name: /work order contract data/i }).closest('section') as HTMLElement
    expect(within(data).getAllByRole('term').map((term) => term.textContent)).not.toContain('Product lines')
    expect(within(data).queryByText('Corsi')).not.toBeInTheDocument()
  })

  it('links the Contratto from the data section, not from a section of its own', () => {
    render(<WorkOrderDetailView workOrder={workOrder()} />)

    expect(screen.getByRole('link', { name: /QUO-0004/ })).toBeInTheDocument()
    expect(sectionTitles()).not.toContain('contract')
  })

  it('has no pencil on the projected rows', () => {
    render(<WorkOrderDetailView workOrder={workOrder()} />)

    expect(screen.queryByRole('button', { name: /edit (commercial|reporter|layout|payment method)/i })).not.toBeInTheDocument()
  })

  it('drops the offer-projected sections on a multi-offer work order', () => {
    render(
      <WorkOrderDetailView
        workOrder={workOrder({
          is_multi_quote: true,
          contract: null,
          quote: null,
          source: null,
          registry: null,
          client_info: null,
          company: null,
        })}
      />,
    )

    const titles = sectionTitles()
    for (const dropped of ['context', 'client info', 'company references']) {
      expect(titles).not.toContain(dropped)
    }
  })

  it('keeps the company references on the right even without additional information (user directive 2026-11-16)', () => {
    render(<WorkOrderDetailView workOrder={workOrder()} />)

    expect(columnOf(/company references/i)).not.toBe(columnOf(/work order contract data/i))
  })

  it('shows the additional information as a fixed section, not collapsible (user directive 2026-11-05)', () => {
    render(<WorkOrderDetailView workOrder={workOrder({ applicable_attributes: [SITE_ACCESS_ATTRIBUTE] })} />)

    expect(screen.getByRole('heading', { level: 3, name: /additional information/i })).toBeInTheDocument()
    expect(screen.queryByRole('button', { name: /^additional information$/i })).not.toBeInTheDocument()
  })
})
