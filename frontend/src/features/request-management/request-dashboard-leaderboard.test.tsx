import { beforeAll, beforeEach, describe, expect, it, vi } from 'vitest'
import type { ReactNode } from 'react'
import { act, fireEvent, render, screen, waitFor, within } from '@testing-library/react'
import { QueryClient, QueryClientProvider } from '@tanstack/react-query'
import i18n from '@/i18n'
import type { Leaderboard } from '@/features/request-management/dashboard-leaderboard'
import type { FormatRulesConfig } from '@/features/request-management/format-rules-api'
import { DashboardLeaderboard } from '@/features/request-management/request-dashboard-leaderboard'

const fetchFormatRulesMock = vi.fn()
vi.mock('@/features/request-management/format-rules-api', async (importOriginal) => ({
  ...(await importOriginal<typeof import('@/features/request-management/format-rules-api')>()),
  fetchFormatRules: (...args: unknown[]) => fetchFormatRulesMock(...args),
}))

beforeAll(async () => {
  await i18n.changeLanguage('it')
})

const RED = { key: 'red', fill: '#F8A3A3', text: '#7F1D1D' }

const NO_RULES: FormatRulesConfig = { rules: [], columns: [], categories: [], colors: [RED], max_rules: 200 }

const LEADERBOARD: Leaderboard = {
  columns: [
    { key: 'telefonate', label: 'Telefonate', max: 4 },
    { key: 'potenziali', label: 'Potenziali', max: 3 },
  ],
  rows: [
    {
      label: 'Ada Rossi',
      values: { telefonate: 4, potenziali: 3 },
      breakdowns: { potenziali: [{ label: 'In trattativa', value: 2 }, { label: 'Validato', value: 1 }] },
      unassigned: false,
    },
  ],
}

function renderLeaderboard(categoryKey = '7') {
  const queryClient = new QueryClient({ defaultOptions: { queries: { retry: false } } })
  const wrapper = ({ children }: { children: ReactNode }) => (
    <QueryClientProvider client={queryClient}>{children}</QueryClientProvider>
  )

  return render(<DashboardLeaderboard leaderboard={LEADERBOARD} categoryKey={categoryKey} />, { wrapper })
}

/** The bar under a value: decorative (aria-hidden), so reached from the value's cell. */
function valueBar(value: string): HTMLElement {
  const bar = screen.getByText(value).closest('td')?.querySelector<HTMLElement>('[aria-hidden="true"] > span')
  if (!bar) {
    throw new Error(`No bar under the value ${value}`)
  }

  return bar
}

beforeEach(() => {
  fetchFormatRulesMock.mockReset().mockResolvedValue(NO_RULES)
})

describe('DashboardLeaderboard status breakdown (task 427193)', () => {
  it("opens an operator's split by status from their Potenziali cell only", () => {
    renderLeaderboard()

    const trigger = screen.getByRole('button', { name: 'Dettaglio per stato di Ada Rossi - Potenziali' })
    expect(screen.getAllByRole('button', { name: /Dettaglio per stato/ })).toHaveLength(1)

    fireEvent.focus(trigger)

    const list = screen.getByRole('list', { name: 'Dettaglio per stato attuale' })
    expect(within(list).getAllByRole('listitem').map((item) => item.textContent)).toEqual([
      'In trattativa: 2',
      'Validato: 1',
    ])
  })
})

describe('DashboardLeaderboard conditional formatting (spec 0453 AC-008)', () => {
  it("colors a value with the first matching rule of the ranking's category", async () => {
    fetchFormatRulesMock.mockResolvedValue({
      ...NO_RULES,
      rules: [{ column_key: 'telefonate', operator: 'gt', value: 3, value_to: null, color: 'red', category_keys: ['7'] }],
    })
    renderLeaderboard('7')

    await waitFor(() => expect(screen.getByText('4')).toHaveStyle({ backgroundColor: RED.fill, color: RED.text }))
    expect(valueBar('4')).toHaveStyle({ backgroundColor: RED.fill })
  })

  it('leaves a value no rule matches without any color, pill and bar alike', async () => {
    renderLeaderboard('7')

    await waitFor(() => expect(fetchFormatRulesMock).toHaveBeenCalled())
    await act(async () => {})
    expect(screen.getByText('4').style.backgroundColor).toBe('')
    expect(valueBar('4').style.backgroundColor).toBe('')
  })

  it('leaves the cells of another category alone', async () => {
    fetchFormatRulesMock.mockResolvedValue({
      ...NO_RULES,
      rules: [{ column_key: 'telefonate', operator: 'gt', value: 3, value_to: null, color: 'red', category_keys: ['7'] }],
    })
    renderLeaderboard('8')

    await waitFor(() => expect(fetchFormatRulesMock).toHaveBeenCalled())
    await act(async () => {})
    expect(screen.getByText('4')).not.toHaveStyle({ color: RED.text })
    expect(valueBar('4')).not.toHaveStyle({ backgroundColor: RED.fill })
  })
})
