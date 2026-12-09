import { beforeAll, beforeEach, describe, expect, it, vi } from 'vitest'
import { quoteLineFixture, SYSTEM_STATUS_OPEN } from '@/features/quotes/quote-fixtures'
import type { ReactElement } from 'react'
import { QueryClient, QueryClientProvider } from '@tanstack/react-query'
import { MemoryRouter } from 'react-router-dom'
import { fireEvent, render, screen, waitFor, within } from '@testing-library/react'
import axios from 'axios'
import i18n from '@/i18n'
import { ConfirmContext } from '@/components/confirm-dialog-context'
import { QuoteDetailView } from '@/features/quotes/quote-detail'
import type { QuoteDetailWithPermissions } from '@/features/quotes/types'
import type { ResourcePermissions } from '@/features/authorization/types'

// Related-record links render only for an actor who can view the target
// module; these tests are not about abilities, so every ability is granted.
vi.mock('@/features/auth/use-abilities', () => ({
  useAbilities: () => ({ can: () => true, hasRole: () => false, roles: [], isLoading: false }),
}))

/**
 * Spec 0070 AC-304/AC-314: the "Download quote" button is gated by
 * `quote.permissions.actions.generate_document` (via `quotes.view`
 * server-side, mirrors the existing `view_activity` action-gating
 * convention), shows a loading state while the request is in flight, and
 * the Layout field renders the persisted name or the kit's empty
 * placeholder.
 */

const generateQuoteDocumentMock = vi.fn()
// Related-record links open their target in a modal through `useModuleOpener`,
// whose mode resolver reads the authenticated user's preference. The preference
// is not what these tests are about, so the resolver is stubbed rather than
// dragging an AuthProvider into every render.
vi.mock('@/features/modules/use-module-open-mode', () => ({
  useModuleOpenMode: () => 'modal',
}))

vi.mock('@/features/quotes/quote-document-api', () => ({
  generateQuoteDocument: (...args: unknown[]) => generateQuoteDocumentMock(...args),
}))

const toastSuccessMock = vi.fn()
const toastErrorMock = vi.fn()
vi.mock('sonner', () => ({
  toast: {
    success: (...args: unknown[]) => toastSuccessMock(...args),
    error: (...args: unknown[]) => toastErrorMock(...args),
  },
}))

const BASE_PERMISSIONS: ResourcePermissions = {
  resource: { view: true, create: true, update: true, delete: true, export: true, import: true },
  fields: {},
  actions: { generate_document: true },
}

function quoteFixture(overrides: Partial<QuoteDetailWithPermissions> = {}): QuoteDetailWithPermissions {
  return {
    id: 9,
    code: 'QUO-0009',
    title: 'Sample quote',
    quote_date: '2026-03-15',
    follow_up_date: null,
    opportunity_id: 55,
    opportunity: { id: 55, name: 'OPP_55' },
    registry_transfer: null,
    quote_system_status_id: 1,
    quote_system_status: SYSTEM_STATUS_OPEN,
    quote_system_statuses: [SYSTEM_STATUS_OPEN],
    applicable_attributes: [],
    attribute_layout: null,
    commercial_id: null,
    commercial_partner_id: null,
    commercial: null,
    commercial_partner: null,
    reporter_id: null,
    reporter: null,
    supervisor_id: null,
    supervisor: null,
    company_id: null,
    company: null,
    company_site_id: null,
    company_site: null,
    operational_site_id: null,
    operational_site: null,
    source_id: null,
    source: null,
    layout_id: null,
    layout: null,
    payment_method_id: null,
    payment_method: null,
    internal_notes: null,
    attribute_values: {},
    offer_lines: [],
    cost_lines: [],
    summary: {
      revenue: { net: '0.00', vat: '0.00', gross: '0.00' },
      cost: { net: '0.00', vat: '0.00', gross: '0.00' },
      margin: { net: '0.00' },
    product_typologies: [],
    },
    created_at: '2026-01-01T00:00:00Z',
    updated_at: '2026-01-01T00:00:00Z',
    permissions: BASE_PERMISSIONS,
    ...overrides,
  }
}

/** Reads a `DetailField`'s value (the sibling `<dd>` of its `<dt>` label). */
function detailValueFor(label: string): string | null {
  const dt = screen.getByText(label)
  return dt.parentElement?.querySelector('dd')?.textContent ?? null
}

beforeAll(async () => {
  await i18n.changeLanguage('en')
})

beforeEach(() => {
  generateQuoteDocumentMock.mockReset()
  toastSuccessMock.mockReset()
  toastErrorMock.mockReset()
})

/**
 * Spec 0085: il dettaglio Offerta monta la sezione Note, che usa React Query.
 * Un client NUOVO per ogni render (non uno condiviso a livello di file) cosi'
 * la cache di un test non puo' influenzarne un altro. Il `MemoryRouter` serve
 * al link verso l'Opportunita' padre; il `ConfirmContext` al form in place
 * (spec 0197), che chiede conferma prima di promuovere un G.A.
 */
function renderDetail(ui: ReactElement) {
  const client = new QueryClient({ defaultOptions: { queries: { retry: false } } })
  return render(
    <QueryClientProvider client={client}>
      <ConfirmContext.Provider value={() => Promise.resolve(true)}>
        <MemoryRouter>{ui}</MemoryRouter>
      </ConfirmContext.Provider>
    </QueryClientProvider>,
  )
}

describe('QuoteDetailView — Download quote button (AC-304)', () => {
  it('shows the button when permissions.actions.generate_document is true', () => {
    renderDetail(<QuoteDetailView quote={quoteFixture()} />)
    expect(screen.getByRole('button', { name: 'Download quote' })).toBeInTheDocument()
  })

  it('hides the button when permissions.actions.generate_document is false', () => {
    const quote = quoteFixture({ permissions: { ...BASE_PERMISSIONS, actions: { generate_document: false } } })
    renderDetail(<QuoteDetailView quote={quote} />)
    expect(screen.queryByRole('button', { name: 'Download quote' })).not.toBeInTheDocument()
  })

  it('generates the document and shows a success toast on click', async () => {
    generateQuoteDocumentMock.mockResolvedValue(undefined)
    renderDetail(<QuoteDetailView quote={quoteFixture()} />)

    screen.getByRole('button', { name: 'Download quote' }).click()

    await waitFor(() => expect(generateQuoteDocumentMock).toHaveBeenCalledWith(9, 'QUO-0009'))
    await waitFor(() => expect(toastSuccessMock).toHaveBeenCalledWith('PDF generated successfully.'))
  })

  it("shows the backend's message on a 422 (AC-303)", async () => {
    const error = new axios.AxiosError('Unprocessable', '422', undefined, undefined, {
      status: 422,
      data: { success: false, message: 'No layout is available to generate this document.' },
    } as never)
    generateQuoteDocumentMock.mockRejectedValue(error)
    renderDetail(<QuoteDetailView quote={quoteFixture()} />)

    screen.getByRole('button', { name: 'Download quote' }).click()

    await waitFor(() =>
      expect(toastErrorMock).toHaveBeenCalledWith('No layout is available to generate this document.'),
    )
  })
})

describe('QuoteDetailView — Layout field (AC-314)', () => {
  it('shows the persisted layout name', () => {
    const quote = quoteFixture({ layout_id: 12, layout: { id: 12, name: 'Offerta economica' } })
    renderDetail(<QuoteDetailView quote={quote} />)
    expect(detailValueFor('Layout')).toBe('Offerta economica')
  })

  it('shows the empty placeholder when no layout is set', () => {
    renderDetail(<QuoteDetailView quote={quoteFixture()} />)
    expect(detailValueFor('Layout')).toBe('—')
  })
})

describe('QuoteDetailView — additional information layout', () => {
  it('lays the values out on the view-mode layout, not the edit-mode one the form hydrates from', () => {
    const quote = quoteFixture({
      applicable_attributes: [
        {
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
            },
      ],
      attribute_values: { site_access: 'Gate 3' },
      attribute_layout: {
          sections: [
            {
              id: 's1',
              title: 'Edit section',
              description: null,
              variant: 'default' as const,
              collapsible: false,
              default_collapsed: false,
              columns: 2 as const,
              sort_order: 0,
              rows: [{ id: 'r1', items: [{ attribute_code: 'site_access', width: 'half' as const }] }],
            },
          ],
        },
      attribute_view_layout: {
          sections: [
            {
              id: 's1',
              title: 'Detail section',
              description: null,
              variant: 'default' as const,
              collapsible: false,
              default_collapsed: false,
              columns: 2 as const,
              sort_order: 0,
              rows: [{ id: 'r1', items: [{ attribute_code: 'site_access', width: 'half' as const }] }],
            },
          ],
        },
    })
    renderDetail(<QuoteDetailView quote={quote} />)

    expect(screen.getByRole('heading', { name: 'Detail section' })).toBeInTheDocument()
    expect(screen.queryByRole('heading', { name: 'Edit section' })).not.toBeInTheDocument()
    expect(screen.getByText('Gate 3')).toBeInTheDocument()
  })
})

/**
 * User directive 2026-08-31: the Offerta carries its own "Segnalatore diritto
 * al buono", so the read-only detail shows the assigned chips just as the
 * Opportunita' detail does.
 */
describe('QuoteDetailView — contract waiting for a product (spec 0442 D-4)', () => {
  const NOTICE = 'Won offer without products: the contract will be generated when you add at least one product.'

  it('shows the notice when the server flags the won offer as waiting for a product', () => {
    renderDetail(<QuoteDetailView quote={quoteFixture({ contract_awaits_product: true })} />)
    expect(screen.getByText(NOTICE)).toBeInTheDocument()
  })

  it('omits the notice otherwise', () => {
    renderDetail(<QuoteDetailView quote={quoteFixture({ contract_awaits_product: false })} />)
    expect(screen.queryByText(NOTICE)).not.toBeInTheDocument()
  })
})

describe('QuoteDetailView — rewards', () => {
  it('renders a chip per assigned reward', () => {
    const quote = quoteFixture({
      rewards: [
        { id: 1, reward_type: { id: 3, name: 'Amazon 10€', color: 'blue' }, assigned_at: '2026-08-01', notes: null },
        { id: 2, reward_type: { id: 4, name: 'Carburante', color: 'amber' }, assigned_at: '2026-08-01', notes: null },
      ],
    })
    renderDetail(<QuoteDetailView quote={quote} />)

    expect(screen.getByText('Amazon 10€')).toBeInTheDocument()
    expect(screen.getByText('Carburante')).toBeInTheDocument()
  })

  // Richiesta utente 2026-08-31: i buoni sono una SEZIONE propria (la stessa
  // che rende la scheda Opportunita'), non piu' una riga di "Anagrafica e
  // contatti". REQUIREMENT CHANGED spec 0331 D-4: senza buoni la sezione resta, con "Nessun buono".
  it('keeps the rewards section with an empty label when the offer has no reward', () => {
    renderDetail(<QuoteDetailView quote={quoteFixture()} />)
    expect(screen.getByText('Rewards')).toBeInTheDocument()
    expect(screen.getByText('No rewards')).toBeInTheDocument()
  })
})

/**
 * Spec 0087 (richiesta utente 2026-08-31): il dettaglio Offerta mostra il suo
 * team, con le etichette risolte dalla categoria prodotto invece del "G.A. n"
 * generico.
 */
describe('QuoteDetailView — Gestori Account', () => {
  it('lists the managers ordered by slot, using the category-resolved labels', () => {
    const quote = quoteFixture({
      managers: [
        { id: 22, name: 'Ugo Verdi', position: 3 },
        { id: 21, name: 'Rita Neri', position: 1 },
      ],
      manager_labels: { '1': 'Commerciale', '3': 'Consulente' },
    })
    renderDetail(<QuoteDetailView quote={quote} />)

    // Risolte dalla categoria, e in ordine di slot benche' il server li abbia
    // restituiti al contrario.
    const labels = screen.getAllByText(/Commerciale|Consulente/).map((node) => node.textContent)
    expect(labels).toEqual(['Commerciale', 'Consulente'])
    expect(screen.getByText('Rita Neri')).toBeInTheDocument()
    expect(screen.getByText('Ugo Verdi')).toBeInTheDocument()
  })

  it('falls back to the generic slot label when the category configures none', () => {
    const quote = quoteFixture({
      managers: [{ id: 21, name: 'Rita Neri', position: 2 }],
      manager_labels: {},
    })
    renderDetail(<QuoteDetailView quote={quote} />)

    expect(screen.getByText('Account manager 2')).toBeInTheDocument()
  })

  it('shows the empty placeholder when the offer has no managers', () => {
    renderDetail(<QuoteDetailView quote={quoteFixture({ managers: [] })} />)

    expect(screen.getByText('Account managers')).toBeInTheDocument()
  })
})


describe('QuoteDetailView — related records', () => {
  // Spec 0417 AC-022
  it('shows the Commercial partner right after the Commercial', () => {
    renderDetail(
      <QuoteDetailView
        quote={quoteFixture({
          commercial_id: 3,
          commercial: { id: 3, name: 'Bruno Bianchi' },
          commercial_partner_id: 7,
          commercial_partner: { id: 7, name: 'Lia Verdi' },
        })}
      />,
    )

    const labels = screen.getAllByText(/^Commercial( partner)?$/).filter((node) => node.tagName === 'DT')
    const rowLabels = labels.map((node) => node.textContent)
    const commercial = labels[rowLabels.indexOf('Commercial')]
    const partner = labels[rowLabels.indexOf('Commercial partner')]
    expect(commercial.parentElement?.nextElementSibling?.querySelector('dt')).toBe(partner)
    expect(partner.nextElementSibling).toHaveTextContent('Lia Verdi')
  })

  it('links the anagrafica, the referents, the company and both sites to their records', () => {
    renderDetail(
      <QuoteDetailView
        quote={quoteFixture({
          registry: { id: 1, name: 'Acme S.p.A.' },
          referent: { id: 2, name: 'Ada Alberti' },
          commercial_id: 3,
          commercial: { id: 3, name: 'Bruno Bianchi' },
          company_id: 4,
          company: { id: 4, name: 'Qualifica Group' },
          company_site_id: 5,
          company_site: { id: 5, name: 'Sede Roma' },
          operational_site_id: 6,
          operational_site: { id: 6, label: 'Via Roma 1 - Milano' },
        })}
      />,
    )

    const hrefOf = (name: string) => screen.getByRole('link', { name }).getAttribute('href')
    expect(hrefOf('Acme S.p.A.')).toBe('/registries/1')
    expect(hrefOf('Ada Alberti')).toBe('/referents/2')
    expect(hrefOf('Bruno Bianchi')).toBe('/referents/3')
    expect(hrefOf('Qualifica Group')).toBe('/companies/4')
    expect(hrefOf('Sede Roma')).toBe('/company-sites/5')
    expect(hrefOf('Via Roma 1 - Milano')).toBe('/operational-sites/6')
  })
})

/** Spec 0173: the anagrafica's documents, read-only, beside the opportunity's. */
describe('QuoteDetailView — registry documents', () => {
  it("shows the Registry documents tab when the offer's registry is known", () => {
    renderDetail(<QuoteDetailView quote={quoteFixture({ registry: { id: 1, name: 'Acme S.p.A.' } })} />)

    expect(screen.getByRole('tab', { name: 'Opportunity documents' })).toBeInTheDocument()
    expect(screen.getByRole('tab', { name: 'Registry documents' })).toBeInTheDocument()
  })

  it('omits the Registry documents tab without a registry', () => {
    renderDetail(<QuoteDetailView quote={quoteFixture({ registry: null })} />)

    expect(screen.queryByRole('tab', { name: 'Registry documents' })).not.toBeInTheDocument()
  })
})

/** Spec 0144 AC-015/AC-016: cost-to-product association, read-only. */
describe('QuoteDetailView — Margine per prodotto', () => {
  it('shows the margin per product block computed from the persisted net amounts', () => {
    const quote = quoteFixture({
      offer_lines: [quoteLineFixture({ id: 1, product_id: 7, net_amount: '100.00' })],
      cost_lines: [quoteLineFixture({ id: 2, product_id: 9, offer_line_id: 1, net_amount: '30.00' })],
    })
    renderDetail(<QuoteDetailView quote={quote} />)

    // User directive 2026-10-07: collapsed inside the summary until asked for.
    expect(screen.queryByText('Margin per product')).not.toBeInTheDocument()
    fireEvent.click(screen.getByRole('button', { name: 'Show advanced data' }))

    expect(screen.getByText('Margin per product')).toBeInTheDocument()
    expect(screen.getByText('70.00')).toBeInTheDocument() // 100.00 - 30.00
    expect(screen.getByText('Generic costs')).toBeInTheDocument()
  })

  it('hides the block without the commissions permission (user decision 2026-09-22)', () => {
    const quote = quoteFixture({
      offer_lines: [quoteLineFixture({ id: 1, product_id: 7, net_amount: '100.00' })],
      permissions: {
        ...BASE_PERMISSIONS,
        fields: { ...BASE_PERMISSIONS.fields, commissions: { visible: false, hidden: true, editable: false, readonly: true, disabled: false, required: false } },
      },
    })
    renderDetail(<QuoteDetailView quote={quote} />)
    expect(screen.queryByRole('button', { name: 'Show advanced data' })).not.toBeInTheDocument()
    expect(screen.queryByText('Margin per product')).not.toBeInTheDocument()
  })

  it('hides the block when the offer has no product row', () => {
    renderDetail(<QuoteDetailView quote={quoteFixture()} />)
    expect(screen.queryByRole('button', { name: 'Show advanced data' })).not.toBeInTheDocument()
    expect(screen.queryByText('Margin per product')).not.toBeInTheDocument()
  })

  it('shows the associated product in the read-only cost list', () => {
    const quote = quoteFixture({
      offer_lines: [
        quoteLineFixture({
          id: 1,
          product_id: 7,
          product: { id: 7, code: 'PRD-1', name: 'Widget Pro', category: null, product_typology: null, business_function: null },
        }),
      ],
      cost_lines: [quoteLineFixture({ id: 2, product_id: 9, offer_line_id: 1 })],
    })
    renderDetail(<QuoteDetailView quote={quote} />)

    // Radix Tabs selects on `onMouseDown`, not `onClick` (no
    // `@testing-library/user-event` in this repo to simulate the full pointer
    // sequence a real click implies).
    fireEvent.mouseDown(screen.getByRole('tab', { name: 'Costs' }))
    // Scoped to the tabpanel: the ALWAYS-visible margins block below uses the
    // SAME "{{product}} (row {{n}})" label for its own product row.
    expect(within(screen.getByRole('tabpanel', { name: 'Costs' })).getByText('Widget Pro (row 1)')).toBeInTheDocument()
  })

  it('shows "Generic cost" for a cost with no association', () => {
    const quote = quoteFixture({
      offer_lines: [quoteLineFixture({ id: 1, product_id: 7 })],
      cost_lines: [quoteLineFixture({ id: 2, product_id: 9, offer_line_id: null })],
    })
    renderDetail(<QuoteDetailView quote={quote} />)

    fireEvent.mouseDown(screen.getByRole('tab', { name: 'Costs' }))
    expect(within(screen.getByRole('tabpanel', { name: 'Costs' })).getByText('Generic cost')).toBeInTheDocument()
  })
})

describe('QuoteDetailView — costs and margins (spec 0412)', () => {
  it('shows the Costs tab, the cost and margin tiles and cards with view_costs', () => {
    const quote = quoteFixture({ permissions: { ...BASE_PERMISSIONS, actions: { ...BASE_PERMISSIONS.actions, view_costs: true } } })
    renderDetail(<QuoteDetailView quote={quote} />)

    expect(screen.getByRole('tab', { name: 'Costs' })).toBeInTheDocument()
    expect(screen.getByText('Net cost')).toBeInTheDocument()
    expect(screen.getByText('Net margin')).toBeInTheDocument()
    expect(screen.getByText('Expected cost')).toBeInTheDocument()
    expect(screen.getByText('Expected margin')).toBeInTheDocument()
  })

  it('hides every cost and margin without view_costs, when the server omits them', () => {
    const quote: QuoteDetailWithPermissions = {
      ...quoteFixture(),
      cost_lines: undefined,
      offer_lines: [quoteLineFixture({ id: 1, product_id: 7, net_amount: '100.00' })],
      summary: { revenue: { net: '100.00', vat: '22.00', gross: '122.00' }, product_typologies: [] },
      permissions: { ...BASE_PERMISSIONS, actions: { ...BASE_PERMISSIONS.actions, view_costs: false } },
    }
    renderDetail(<QuoteDetailView quote={quote} />)

    expect(screen.getByRole('tab', { name: 'Offer' })).toBeInTheDocument()
    expect(screen.queryByRole('tab', { name: 'Costs' })).not.toBeInTheDocument()
    expect(screen.queryByText('Net cost')).not.toBeInTheDocument()
    expect(screen.queryByText('Net margin')).not.toBeInTheDocument()
    expect(screen.queryByText('Expected cost')).not.toBeInTheDocument()
    expect(screen.queryByText('Expected margin')).not.toBeInTheDocument()
    expect(screen.queryByRole('button', { name: 'Show advanced data' })).not.toBeInTheDocument()
  })
})

// Spec 0331 AC-006: the shared record skeleton order and titles.
describe('QuoteDetailView — record skeleton layout', () => {
  it('renders data, Context, contacts, Rewards, Team, company and document in that order', () => {
    renderDetail(<QuoteDetailView quote={quoteFixture()} />)

    const titles = screen.getAllByRole('heading', { level: 3 }).map((heading) => heading.textContent?.toLowerCase())
    const positions = ['context', 'registry and contacts', 'rewards', 'team', 'document and payment'].map((title) =>
      titles.indexOf(title),
    )

    expect(positions.every((position) => position >= 0)).toBe(true)
    expect(positions).toEqual([...positions].sort((a, b) => a - b))
  })
})
