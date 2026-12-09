import { beforeAll, beforeEach, describe, expect, it, vi } from 'vitest'
import { fireEvent, render, screen, waitFor } from '@testing-library/react'
import { QueryClient, QueryClientProvider } from '@tanstack/react-query'
import { toast } from 'sonner'
import i18n from '@/i18n'
import { saveParentCategoryMenu } from '@/features/system-settings/api'
import { ParentCategoryMenuEditor } from '@/features/system-settings/parent-category-menu-editor'
import type { ParentCategoryMenu } from '@/features/system-settings/types'

vi.mock('@/features/system-settings/api', () => ({ saveParentCategoryMenu: vi.fn(), fetchParentCategoryMenus: vi.fn() }))
vi.mock('sonner', () => ({ toast: { success: vi.fn(), error: vi.fn() } }))

const MENU: ParentCategoryMenu = {
  module: 'work-orders',
  label: 'navigation.workOrders',
  entries: [
    { product_category_id: 3, name: 'ISO', is_enabled: true },
    { product_category_id: 5, name: 'SOA', is_enabled: false },
  ],
}

function renderEditor(menu: ParentCategoryMenu = MENU) {
  const client = new QueryClient({ defaultOptions: { mutations: { retry: false } } })
  return render(
    <QueryClientProvider client={client}>
      <ParentCategoryMenuEditor menu={menu} />
    </QueryClientProvider>,
  )
}

beforeAll(async () => {
  await i18n.changeLanguage('it')
})

beforeEach(() => {
  vi.mocked(saveParentCategoryMenu).mockReset()
  vi.mocked(toast.success).mockReset()
})

describe('ParentCategoryMenuEditor (spec 0440)', () => {
  it('lists the entries in order with their switch and the shown count', () => {
    renderEditor()

    expect(screen.getAllByRole('listitem').map((row) => row.textContent)).toEqual(['ISO', 'SOA'])
    expect(screen.getByRole('switch', { name: 'Mostra ISO nel menu' })).toBeChecked()
    expect(screen.getByRole('switch', { name: 'Mostra SOA nel menu' })).not.toBeChecked()
    expect(screen.getByText('1 di 2 visibili')).toBeInTheDocument()
  })

  it('saves the switches in display order and confirms it', async () => {
    vi.mocked(saveParentCategoryMenu).mockResolvedValue(MENU)
    renderEditor()

    fireEvent.click(screen.getByRole('switch', { name: 'Mostra SOA nel menu' }))
    fireEvent.click(screen.getByRole('switch', { name: 'Mostra ISO nel menu' }))
    fireEvent.click(screen.getByRole('button', { name: 'Salva' }))

    await waitFor(() =>
      expect(saveParentCategoryMenu).toHaveBeenCalledWith('work-orders', [
        { product_category_id: 3, is_enabled: false },
        { product_category_id: 5, is_enabled: true },
      ]),
    )
    await waitFor(() => expect(toast.success).toHaveBeenCalledWith('Voci di menu salvate.'))
  })

  it('shows or hides every entry at once', async () => {
    vi.mocked(saveParentCategoryMenu).mockResolvedValue(MENU)
    renderEditor()

    fireEvent.click(screen.getByRole('button', { name: 'Mostra tutte' }))
    expect(screen.getByText('2 di 2 visibili')).toBeInTheDocument()
    fireEvent.click(screen.getByRole('button', { name: 'Nascondi tutte' }))
    fireEvent.click(screen.getByRole('button', { name: 'Salva' }))

    await waitFor(() =>
      expect(saveParentCategoryMenu).toHaveBeenCalledWith('work-orders', [
        { product_category_id: 3, is_enabled: false },
        { product_category_id: 5, is_enabled: false },
      ]),
    )
  })

  it('says so when the menu has no parent category', () => {
    renderEditor({ ...MENU, entries: [] })

    expect(screen.getByText('Nessuna categoria madre attuale e attiva per questo menu.')).toBeInTheDocument()
  })
})
