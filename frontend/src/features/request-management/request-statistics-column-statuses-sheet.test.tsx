import { beforeAll, beforeEach, describe, expect, it, vi } from 'vitest'
import type { ReactNode } from 'react'
import { fireEvent, render, screen, waitFor, within } from '@testing-library/react'
import { QueryClient, QueryClientProvider } from '@tanstack/react-query'
import i18n from '@/i18n'
import type { ColumnStatusesConfig } from '@/features/request-management/column-statuses-api'
import type { FormatRulesConfig } from '@/features/request-management/format-rules-api'
import { RequestStatisticsColumnStatusesButton } from '@/features/request-management/request-statistics-column-statuses-sheet'

/**
 * Spec 0391 AC-012: the "Colonne e stati" action appears only with
 * `request-statistics.update`; its sheet shows the statuses chosen for the
 * active column, filters them by search, and "Save" sends every column.
 */

const canMock = vi.fn<(permission: string) => boolean>()
vi.mock('@/features/auth/use-abilities', () => ({
  useAbilities: () => ({ can: (permission: string) => canMock(permission), hasRole: () => false, roles: [], isLoading: false }),
}))

const fetchColumnStatusesMock = vi.fn()
const saveColumnStatusesMock = vi.fn()
vi.mock('@/features/request-management/column-statuses-api', async (importOriginal) => ({
  ...(await importOriginal<typeof import('@/features/request-management/column-statuses-api')>()),
  fetchColumnStatuses: (...args: unknown[]) => fetchColumnStatusesMock(...args),
  saveColumnStatuses: (...args: unknown[]) => saveColumnStatusesMock(...args),
}))

const fetchFormatRulesMock = vi.fn()
const saveFormatRulesMock = vi.fn()
vi.mock('@/features/request-management/format-rules-api', async (importOriginal) => ({
  ...(await importOriginal<typeof import('@/features/request-management/format-rules-api')>()),
  fetchFormatRules: (...args: unknown[]) => fetchFormatRulesMock(...args),
  saveFormatRules: (...args: unknown[]) => saveFormatRulesMock(...args),
}))

const FORMAT_CONFIG: FormatRulesConfig = {
  rules: [{ column_key: 'richiami', operator: 'gt', value: 5, value_to: null, color: 'red', category_keys: [] }],
  columns: [
    { key: 'telefonate', label: 'N. Telefonate Effettuate' },
    { key: 'richiami', label: 'Richiami non gestiti' },
  ],
  categories: [{ key: '7', label: 'GOL', path_label: 'GOL', depth: 0, parent_key: null, columns: ['telefonate', 'richiami'] }],
  colors: [
    { key: 'red', fill: '#F8A3A3', text: '#7F1D1D' },
    { key: 'green', fill: '#9FE0B4', text: '#14532D' },
  ],
  max_rules: 200,
}

const CONFIG: ColumnStatusesConfig = {
  columns: [
    { key: 'unhandled_new_contacts', twin_key: 'nuovi_contatti', status_ids: [10] },
    { key: 'current_potentials', twin_key: 'potenziali', status_ids: [11] },
    { key: 'associati', twin_key: null, status_ids: [] },
    { key: 'trattative_concluse', twin_key: null, status_ids: [] },
    { key: 'invio_presa_in_carico', twin_key: null, status_ids: [] },
  ],
  workflows: [
    {
      id: null,
      name: 'Stati predefiniti',
      is_active: true,
      categories: [],
      statuses: [{ id: 1, name: 'Aperta', group: 'open', color: null }],
    },
    {
      id: 26,
      name: 'ISO',
      is_active: true,
      categories: ['ISO 9001'],
      statuses: [
        { id: 10, name: 'Nuovo Contatto', group: 'open', color: null },
        { id: 11, name: 'In trattativa', group: 'pending', color: null },
        { id: 12, name: 'Rimandata', group: 'open', color: null },
      ],
    },
  ],
}

function renderButton() {
  const queryClient = new QueryClient({ defaultOptions: { queries: { retry: false } } })
  const wrapper = ({ children }: { children: ReactNode }) => (
    <QueryClientProvider client={queryClient}>{children}</QueryClientProvider>
  )

  return render(<RequestStatisticsColumnStatusesButton />, { wrapper })
}

async function openSheet() {
  fireEvent.click(screen.getByRole('button', { name: 'Columns and statuses' }))
  return screen.findByRole('dialog')
}

beforeAll(async () => {
  await i18n.changeLanguage('en')
})

beforeEach(() => {
  canMock.mockReset().mockImplementation((permission) => permission === 'request-statistics.update')
  fetchColumnStatusesMock.mockReset().mockResolvedValue(CONFIG)
  saveColumnStatusesMock.mockReset().mockResolvedValue(CONFIG)
  fetchFormatRulesMock.mockReset().mockResolvedValue(FORMAT_CONFIG)
  saveFormatRulesMock.mockReset().mockResolvedValue(FORMAT_CONFIG)
})

describe('RequestStatisticsColumnStatusesButton (spec 0391)', () => {
  it('is hidden without request-statistics.update and fetches nothing', () => {
    canMock.mockReturnValue(false)
    renderButton()

    expect(screen.queryByRole('button', { name: 'Columns and statuses' })).not.toBeInTheDocument()
    expect(fetchColumnStatusesMock).not.toHaveBeenCalled()
  })

  it('checks the statuses chosen for the active column and switches column from the tabs', async () => {
    renderButton()
    const dialog = await openSheet()

    expect(await within(dialog).findByRole('checkbox', { name: 'Nuovo Contatto' })).toBeChecked()
    expect(within(dialog).getByRole('checkbox', { name: 'In trattativa' })).not.toBeChecked()
    expect(within(dialog).getByText('Also applies to "Unhandled New Contacts (selected period)".')).toBeInTheDocument()

    fireEvent.click(within(dialog).getByRole('tab', { name: 'Potential Leads (1)' }))

    expect(within(dialog).getByRole('checkbox', { name: 'In trattativa' })).toBeChecked()
    expect(within(dialog).getByRole('checkbox', { name: 'Nuovo Contatto' })).not.toBeChecked()
  })

  it('filters the workflows and statuses by search', async () => {
    renderButton()
    const dialog = await openSheet()
    await within(dialog).findByRole('checkbox', { name: 'Aperta' })

    fireEvent.change(within(dialog).getByRole('searchbox'), { target: { value: 'rimand' } })

    expect(within(dialog).getByRole('checkbox', { name: 'Rimandata' })).toBeInTheDocument()
    expect(within(dialog).queryByRole('checkbox', { name: 'Aperta' })).not.toBeInTheDocument()
    expect(within(dialog).queryByRole('checkbox', { name: 'Nuovo Contatto' })).not.toBeInTheDocument()
  })

  it('saves the choice of every column, the edited one included', async () => {
    renderButton()
    const dialog = await openSheet()
    const save = within(dialog).getByRole('button', { name: 'Save' })
    expect(save).toBeDisabled()

    fireEvent.click(await within(dialog).findByRole('checkbox', { name: 'Rimandata' }))
    fireEvent.click(save)

    await waitFor(() => expect(saveColumnStatusesMock).toHaveBeenCalledTimes(1))
    expect(saveColumnStatusesMock.mock.calls[0][1]).toEqual({
      unhandled_new_contacts: [10, 12],
      current_potentials: [11],
      associati: [],
      trattative_concluse: [],
      invio_presa_in_carico: [],
    })
  })
})

async function openFormatting() {
  const dialog = await openSheet()
  fireEvent.click(within(dialog).getByRole('radio', { name: 'Conditional formatting' }))
  await within(dialog).findByRole('listitem', { name: 'Rule 1' })
  return dialog
}

describe('Conditional formatting section (spec 0453 AC-009)', () => {
  it('reads each rule as a sentence with its color and the all-categories default', async () => {
    renderButton()
    const dialog = await openFormatting()
    const rule = within(dialog).getByRole('listitem', { name: 'Rule 1' })

    expect(within(rule).getByRole('combobox', { name: 'Rule 1 - Column' })).toHaveTextContent('Richiami non gestiti')
    expect(within(rule).getByRole('combobox', { name: 'Rule 1 - Condition' })).toHaveTextContent('is greater than')
    expect(within(rule).getByRole('textbox', { name: 'Rule 1 - Value' })).toHaveValue('5')
    expect(within(rule).getByRole('radio', { name: 'Red' })).toBeChecked()
    expect(within(rule).getByRole('button', { name: 'Rule 1 - Categories' })).toHaveTextContent('All categories')
    expect(within(dialog).getByText('Rules higher up take priority over the ones below.')).toBeInTheDocument()
  })

  it('adds a new rule on top and will not save it until its value is filled in', async () => {
    renderButton()
    const dialog = await openFormatting()

    fireEvent.click(within(dialog).getByRole('button', { name: 'Add rule' }))
    const added = within(dialog).getByRole('listitem', { name: 'Rule 1' })
    expect(within(added).getByRole('textbox', { name: 'Rule 1 - Value' })).toHaveValue('')
    expect(within(dialog).getByRole('textbox', { name: 'Rule 2 - Value' })).toHaveValue('5')

    fireEvent.click(within(dialog).getByRole('button', { name: 'Save' }))

    expect(await within(added).findByRole('alert')).toHaveTextContent('Enter a whole number from 0 up.')
    expect(within(added).getByRole('textbox', { name: 'Rule 1 - Value' })).toHaveAttribute('aria-invalid', 'true')
    expect(saveFormatRulesMock).not.toHaveBeenCalled()

    fireEvent.change(within(added).getByRole('textbox', { name: 'Rule 1 - Value' }), { target: { value: '0' } })
    fireEvent.click(within(added).getByRole('radio', { name: 'Green' }))
    fireEvent.click(within(dialog).getByRole('button', { name: 'Save' }))

    await waitFor(() => expect(saveFormatRulesMock).toHaveBeenCalledTimes(1))
    expect(saveFormatRulesMock.mock.calls[0][1]).toEqual([
      { column_key: 'telefonate', operator: 'gt', value: 0, value_to: null, color: 'green', category_keys: [] },
      FORMAT_CONFIG.rules[0],
    ])
    expect(saveColumnStatusesMock).not.toHaveBeenCalled()
  })

  it('flags a reversed range as soon as it is typed', async () => {
    fetchFormatRulesMock.mockResolvedValue({
      ...FORMAT_CONFIG,
      rules: [{ ...FORMAT_CONFIG.rules[0], operator: 'between', value: 5, value_to: 8 }],
    })
    renderButton()
    const dialog = await openFormatting()

    fireEvent.change(within(dialog).getByRole('textbox', { name: 'Rule 1 - Maximum value' }), { target: { value: '3' } })

    expect(within(dialog).getByRole('alert')).toHaveTextContent('The maximum value must be equal to or greater than the first value.')
  })

  it('moves, duplicates and deletes rules, the order being the one saved', async () => {
    renderButton()
    const dialog = await openFormatting()

    fireEvent.click(within(dialog).getByRole('button', { name: 'Add rule' }))
    fireEvent.change(within(dialog).getByRole('textbox', { name: 'Rule 1 - Value' }), { target: { value: '1' } })
    fireEvent.click(within(within(dialog).getByRole('listitem', { name: 'Rule 1' })).getByRole('button', { name: 'Move down' }))
    fireEvent.click(within(within(dialog).getByRole('listitem', { name: 'Rule 1' })).getByRole('button', { name: 'Duplicate' }))
    fireEvent.click(within(within(dialog).getByRole('listitem', { name: 'Rule 2' })).getByRole('button', { name: 'Delete' }))
    fireEvent.click(within(dialog).getByRole('button', { name: 'Save' }))

    await waitFor(() => expect(saveFormatRulesMock).toHaveBeenCalledTimes(1))
    expect(saveFormatRulesMock.mock.calls[0][1].map((saved: { value: number }) => saved.value)).toEqual([5, 1])
  })
})
