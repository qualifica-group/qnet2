import { beforeAll, beforeEach, describe, expect, it, vi } from 'vitest'
import { fireEvent, render, screen, waitFor, within } from '@testing-library/react'
import { QueryClient, QueryClientProvider } from '@tanstack/react-query'
import { MemoryRouter } from 'react-router-dom'
import i18n from '@/i18n'
import { ConfirmDialogProvider } from '@/components/confirm-dialog'
import { ResourcePermissionsProvider } from '@/features/authorization/permissions'
import { PurchaseRequestDetailView } from '@/features/purchase-requests/purchase-request-detail'
import { PurchaseRequestForm } from '@/features/purchase-requests/purchase-request-form'
import { makeLine, makeRequest } from '@/features/purchase-requests/purchase-request-fixtures'
import { toResourcePermissions } from '@/features/purchase-requests/purchase-request-permissions'
import type { LineCapability, PurchaseRequest } from '@/features/purchase-requests/types'
import type { ProductDetailWithPermissions } from '@/features/products/types'

const FOR_SELECT_ITEMS: Record<string, unknown[]> = {
  products: [{ id: 20, label: 'Monitor' }],
  registries: [{ id: 12, label: 'Rossi Srl' }],
}

vi.mock('@/features/for-select/api', async (importOriginal) => ({
  ...(await importOriginal<typeof import('@/features/for-select/api')>()),
  fetchForSelect: vi.fn(async (resource: string) => ({
    items: FOR_SELECT_ITEMS[resource] ?? [],
    export_link: null,
    pagination: { total: 0, offset: 0, limit: 25, total_pages: 1 },
  })),
}))

const fetchProductMock = vi.fn<(id: number) => Promise<ProductDetailWithPermissions>>()
vi.mock('@/features/products/api', async (importOriginal) => ({
  ...(await importOriginal<typeof import('@/features/products/api')>()),
  fetchProduct: (id: number) => fetchProductMock(id),
}))

vi.mock('@/features/attachments/api', async (importOriginal) => ({
  ...(await importOriginal<typeof import('@/features/attachments/api')>()),
  // REQUIREMENT CHANGED (spec 0343): the list carries the legacy link beside the documents.
  listAttachments: vi.fn().mockResolvedValue({ documents: [], legacyUrl: null }),
}))

vi.mock('@/features/auth/use-abilities', () => ({
  useAbilities: () => ({ can: () => true, hasRole: () => false, roles: [], isLoading: false }),
}))

vi.mock('sonner', () => ({ toast: { success: vi.fn(), error: vi.fn(), warning: vi.fn(), info: vi.fn() } }))

function renderDetail(request: PurchaseRequest) {
  const client = new QueryClient({ defaultOptions: { queries: { retry: false } } })
  return render(
    <QueryClientProvider client={client}>
      <ConfirmDialogProvider>
        <MemoryRouter>
          <PurchaseRequestDetailView request={request} onBack={vi.fn()} onDeleted={vi.fn()} />
        </MemoryRouter>
      </ConfirmDialogProvider>
    </QueryClientProvider>,
  )
}

function renderCreate() {
  const client = new QueryClient({ defaultOptions: { queries: { retry: false } } })
  return render(
    <QueryClientProvider client={client}>
      <ConfirmDialogProvider>
        <ResourcePermissionsProvider permissions={toResourcePermissions(makeRequest())}>
          <PurchaseRequestForm currentUser={{ id: 3, name: 'Mario Rossi' }} onSaved={vi.fn()} onCancel={vi.fn()} />
        </ResourcePermissionsProvider>
      </ConfirmDialogProvider>
    </QueryClientProvider>,
  )
}

/** Opens the in-place editor of a saved line on the detail (spec 0256 D-7). */
function editLine(n: number) {
  fireEvent.click(screen.getByRole('button', { name: `Edit line ${n}` }))
}

function lockedAbilities(updateSupplier: boolean) {
  const capabilities: LineCapability[] = updateSupplier ? ['fulfill'] : []
  return { update: false, delete: false, transitions: [], capabilities, update_supplier: updateSupplier }
}

const NO_UPDATE = { update: false, delete: false, close: false, notify_manager: false, view_activity: true }

beforeAll(async () => {
  await i18n.changeLanguage('en')
})

beforeEach(() => {
  fetchProductMock.mockReset().mockResolvedValue({
    id: 20,
    name: 'Monitor 27',
    price: '199.00',
    unit_of_measure_id: 2,
    vat_rate_id: 1,
    vat_rate: { id: 1, name: 'IVA 22%', rate: 22 },
    // Spec 0320: the product's suppliers replace its single supplier_id/supplier.
    suppliers: [{ supplier_id: 12, name: 'Rossi Srl', price: '250.00', cost: '150.00', is_default: true }],
  } as unknown as ProductDetailWithPermissions)
})

describe('line supplier (spec 0209 AC-012)', () => {
  it('has no supplier in the header but one picker per line', () => {
    renderDetail(makeRequest({ lines: [makeLine({ id: 11 }), makeLine({ id: 12, position: 2 })] }))

    expect(screen.queryByRole('combobox', { name: /^Supplier$/ })).not.toBeInTheDocument()
    editLine(2)
    expect(screen.getByRole('combobox', { name: 'Supplier 2' })).toBeEnabled()
  })

  it('shows the supplier of a saved line', () => {
    renderDetail(makeRequest({ lines: [makeLine({ supplier: { id: 12, name: 'Rossi Srl' } })] }))

    expect(within(screen.getByRole('listitem', { name: 'Line 1' })).getByText('Rossi Srl')).toBeInTheDocument()
    editLine(1)
    expect(screen.getByRole('combobox', { name: 'Supplier 1' })).toHaveTextContent('Rossi Srl')
  })

  it('proposes the default supplier of the picked product, still editable', async () => {
    renderCreate()

    fireEvent.click(screen.getByRole('combobox', { name: /Product 1/ }))
    fireEvent.click(await screen.findByRole('option', { name: /Monitor/ }))

    await waitFor(() => expect(screen.getByRole('combobox', { name: 'Supplier 1' })).toHaveTextContent('Rossi Srl'))
    expect(screen.getByRole('combobox', { name: 'Supplier 1' })).toBeEnabled()
  })
})

describe('supplier freeze on a locked line (spec 0209 AC-013)', () => {
  // REQUIREMENT CHANGED (spec 0208 D-19): price and VAT rate of an approved line stay editable until ordered.
  it('enables only the supplier, the price and the VAT rate of an approved line when the RDA is updatable', () => {
    renderDetail(makeRequest({ lines: [makeLine({ status: 'approved', abilities: lockedAbilities(true) })] }))

    editLine(1)
    expect(screen.getByRole('combobox', { name: 'Supplier 1' })).toBeEnabled()
    expect(screen.getByLabelText('Unit price 1')).toBeEnabled()
    expect(screen.getByLabelText('Description 1')).toBeDisabled()
    expect(screen.getByLabelText('Quantity 1')).toBeDisabled()
    expect(screen.getByRole('combobox', { name: /Product 1/ })).toBeDisabled()
    expect(screen.getByRole('combobox', { name: /Unit 1/ })).toBeDisabled()
    expect(screen.getByRole('combobox', { name: /VAT rate 1/ })).toBeEnabled()
    expect(screen.getByRole('button', { name: 'Extract the VAT from the price 1' })).toBeInTheDocument()
    expect(screen.getByRole('button', { name: 'Save' })).toBeInTheDocument()
  })

  it('lets whoever may update the RDA edit the price of an approved line without update_supplier (spec 0208 D-19)', () => {
    renderDetail(makeRequest({ lines: [makeLine({ status: 'approved', abilities: lockedAbilities(false) })] }))

    editLine(1)
    expect(screen.getByLabelText('Unit price 1')).toBeEnabled()
    expect(screen.getByRole('combobox', { name: 'Supplier 1' })).toBeDisabled()
  })

  it('offers no line editor when the RDA itself is not updatable', () => {
    renderDetail(
      makeRequest({
        lines: [makeLine({ status: 'approved', abilities: lockedAbilities(true) })],
        abilities: NO_UPDATE,
      }),
    )

    expect(screen.queryByRole('button', { name: 'Edit line 1' })).not.toBeInTheDocument()
    expect(screen.queryByRole('button', { name: 'Save' })).not.toBeInTheDocument()
  })

  it('offers no line editor without update_supplier on a locked line', () => {
    renderDetail(makeRequest({ lines: [makeLine({ status: 'ordered', abilities: lockedAbilities(false) })] }))

    expect(screen.queryByRole('button', { name: 'Edit line 1' })).not.toBeInTheDocument()
  })
})

describe('compact line actions (spec 0209 AC-014)', () => {
  it('exposes the actions as icon-only buttons with an accessible name and no visible text', () => {
    renderDetail(makeRequest())
    editLine(1)
    const line = screen.getByRole('listitem', { name: 'Line 1' })

    for (const name of ['Reason 1', 'Change line status', 'Extract the VAT from the price 1', 'Line documents 1', 'Remove line 1']) {
      expect(within(line).getByRole('button', { name })).toHaveTextContent('')
    }
  })

  it('opens the reason popover bound to the open line and highlights the icon once written', async () => {
    renderDetail(makeRequest({ lines: [makeLine({ reason: null })] }))
    editLine(1)
    const emptyClass = screen.getByRole('button', { name: 'Reason 1' }).className

    fireEvent.click(screen.getByRole('button', { name: 'Reason 1' }))
    const textarea = await screen.findByRole('textbox', { name: 'Reason 1' })
    expect(textarea).not.toHaveAttribute('readonly')
    fireEvent.change(textarea, { target: { value: 'Replaces the broken one' } })

    await waitFor(() => expect(screen.getByRole('button', { name: 'Reason 1' }).className).not.toBe(emptyClass))
    expect(screen.getByRole('textbox', { name: 'Reason 1' })).toHaveValue('Replaces the broken one')
  })

  it('shows the reason of a closed line read-only', async () => {
    renderDetail(makeRequest({ lines: [makeLine({ status: 'ordered', reason: 'Because', abilities: lockedAbilities(false) })] }))

    fireEvent.click(screen.getByRole('button', { name: 'Reason 1' }))

    expect(await screen.findByRole('textbox', { name: 'Reason 1' })).toHaveAttribute('readonly')
    expect(screen.getByRole('textbox', { name: 'Reason 1' })).toHaveValue('Because')
  })

  it('exposes taxable and VAT of the line on the total (accessible name and tooltip)', async () => {
    renderDetail(makeRequest())

    const total = screen.getByLabelText(/^Total 1: /)
    expect(total).toHaveAccessibleName(/Taxable 200\.00, VAT 44\.00/)
    fireEvent.focus(total)

    expect((await screen.findAllByText(/^Taxable 200\.00, VAT 44\.00$/)).length).toBeGreaterThan(0)
  })
})
