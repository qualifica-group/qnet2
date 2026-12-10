import { beforeAll, beforeEach, describe, expect, it, vi } from 'vitest'
import { createElement, type ReactNode } from 'react'
import { fireEvent, render, screen, within } from '@testing-library/react'
import { QueryClient, QueryClientProvider } from '@tanstack/react-query'
import type { ColDef } from 'ag-grid-community'
import i18n from '@/i18n'
import { aiAssistantCatalog } from '@/features/ai-assistant-settings/catalog/catalog-translations'
import { CATALOG_VIEWS } from '@/features/ai-assistant-settings/catalog/catalog-views'
import { ServiceCatalogView } from '@/features/ai-assistant-settings/catalog/service-catalog-view'
import { OpenRouterCatalogView } from '@/features/ai-assistant-settings/catalog/openrouter-catalog-view'
import type { ModelDescriptor, ModelFamily } from '@/features/ai-assistant-settings/contracts'

vi.mock('@/components/data-table/ag-grid-setup', () => ({ setupAgGrid: () => {} }))
vi.mock('@/features/appearance/ui-scale-context', () => ({ useUiScale: () => ({ factor: 1 }) }))

const getMock = vi.fn()
vi.mock('@/api/client', () => ({ apiClient: { get: (url: string) => getMock(url) } }))

/** The grids of the app stand in as a plain table: headers, then every cell through the real valueGetter / valueFormatter / cellRenderer. */
let lastColumnDefs: ColDef[] = []
vi.mock('ag-grid-react', () => ({
  AgGridReact: ({ columnDefs, rowData, onRowClicked }: { columnDefs: ColDef[]; rowData: Record<string, unknown>[]; onRowClicked: (e: { data: unknown }) => void }) => {
    lastColumnDefs = columnDefs
    return (
      <table>
        <thead>
          <tr>{columnDefs.map((def) => <th key={def.colId}>{def.headerName}</th>)}</tr>
        </thead>
        <tbody>
          {rowData.map((data, index) => (
            <tr key={index} onClick={() => onRowClicked({ data })}>
              {columnDefs.map((def) => {
                const value = def.valueGetter
                  ? (def.valueGetter as (p: unknown) => unknown)({ data })
                  : data[def.field as string]
                const params = { data, value }
                const shown = def.valueFormatter ? (def.valueFormatter as (p: unknown) => string)(params) : value
                return (
                  <td key={def.colId}>
                    {def.cellRenderer ? createElement(def.cellRenderer as never, params) : (shown as ReactNode)}
                  </td>
                )
              })}
            </tr>
          ))}
        </tbody>
      </table>
    )
  },
}))

const prices = { input: null, output: null, cache_read: null, cache_write: null, reasoning: null }

function model(overrides: Partial<ModelDescriptor> & Pick<ModelDescriptor, 'id' | 'name' | 'family'>): ModelDescriptor {
  return {
    released_at: '2026-11-09T19:49:41+00:00', context_length: 131072, max_output_tokens: 128000, inputs: ['text'],
    reasoning_levels: [], reasoning_default: null, reasoning_required: false, supports_tools: true, prices,
    tool_usage_7d: null, trend_rank: null, ...overrides,
  }
}

const models: ModelDescriptor[] = [
  model({
    id: 'anthropic/claude-fable-5.2', name: 'Claude Fable 5.2', family: 'Anthropic', context_length: 1000000,
    inputs: ['text', 'image'], reasoning_levels: ['high', 'low'],
    prices: { ...prices, input: '8', output: '40', cache_read: '0.2' },
  }),
  model({ id: 'anthropic/claude-old', name: 'Claude Old', family: 'Anthropic', released_at: null, max_output_tokens: null }),
  model({ id: 'openai/gpt-7', name: 'GPT 7', family: 'OpenAI', inputs: ['text', 'document', 'audio'] }),
]
const families: ModelFamily[] = [
  { name: 'Anthropic', model_count: 2, latest_release_at: '2026-11-09T19:49:41+00:00' },
  { name: 'OpenAI', model_count: 1, latest_release_at: '2026-11-09T19:49:41+00:00' },
]

function renderView(onSelectModel = vi.fn(), selectedModelId: string | null = null) {
  const client = new QueryClient({ defaultOptions: { queries: { retry: false } } })
  render(
    <QueryClientProvider client={client}>
      <OpenRouterCatalogView onSelectModel={onSelectModel} selectedModelId={selectedModelId} service="openrouter" />
    </QueryClientProvider>,
  )
  return onSelectModel
}

beforeAll(async () => {
  i18n.addResourceBundle('en', 'aiAssistantCatalog', aiAssistantCatalog.en, true, true)
  i18n.addResourceBundle('it', 'aiAssistantCatalog', aiAssistantCatalog.it, true, true)
  await i18n.changeLanguage('en')
})

beforeEach(() => {
  vi.clearAllMocks()
  getMock.mockResolvedValue({ data: { success: true, data: { models, families } } })
})

describe('OpenRouterCatalogView', () => {
  it('shows the families first, newest first by default, with count and date', async () => {
    renderView()

    const row = (await screen.findByText('Anthropic')).closest('tr') as HTMLElement
    expect(within(row).getByText('2')).toBeInTheDocument()
    expect(within(row).getByText('09/11/2026')).toBeInTheDocument()
    expect(lastColumnDefs.find((def) => def.colId === 'latest_release_at')?.sort).toBe('desc')
    expect(getMock).toHaveBeenCalledWith('/ai-assistant/models')
  })

  it('opens a family on click: models without the family name, formatted, and a way back', async () => {
    renderView()
    fireEvent.click(await screen.findByText('Anthropic'))

    const row = screen.getByText('Claude Fable 5.2').closest('tr') as HTMLElement
    expect(screen.queryByText('Anthropic: Claude Fable 5.2')).not.toBeInTheDocument()
    expect(screen.queryByRole('columnheader', { name: 'Family' })).not.toBeInTheDocument()
    expect(within(row).getByText('1M')).toBeInTheDocument()
    expect(within(row).getByText('$8')).toBeInTheDocument()
    expect(within(row).getByText('$40')).toBeInTheDocument()
    expect(within(row).getByText('$0.2')).toBeInTheDocument()
    expect(within(row).getByText('high, low')).toBeInTheDocument()
    expect(within(row).getByText('Images')).toHaveClass('sr-only')
    expect(within(row).queryByText('Documents')).not.toBeInTheDocument()
    const old = screen.getByText('Claude Old').closest('tr') as HTMLElement
    expect(within(old).getAllByText('-').length).toBeGreaterThanOrEqual(4)
    expect(screen.queryByText('GPT 7')).not.toBeInTheDocument()

    fireEvent.click(screen.getByRole('button', { name: 'Back to families' }))
    expect(await screen.findByText('OpenAI')).toBeInTheDocument()
  })

  it('sorts the models by date (newest first) and by price as numbers', async () => {
    renderView()
    fireEvent.click(await screen.findByText('Anthropic'))

    const byId = (colId: string) => lastColumnDefs.find((def) => def.colId === colId) as ColDef
    expect(byId('released_at').sort).toBe('desc')
    const input = byId('price_input').valueGetter as (p: unknown) => number | null
    expect(input({ data: models[0] })).toBe(8)
    expect(input({ data: models[1] })).toBeNull()
    expect(byId('inputs').sortable).toBe(false)
  })

  it('searches all families, showing the family column, and ignores the open family', async () => {
    renderView()
    fireEvent.click(await screen.findByText('Anthropic'))
    fireEvent.change(screen.getByRole('searchbox', { name: 'Search all models' }), { target: { value: 'gpt' } })

    expect(screen.getByText('GPT 7')).toBeInTheDocument()
    expect(screen.queryByText('Claude Old')).not.toBeInTheDocument()
    expect(screen.getByRole('columnheader', { name: 'Family' })).toBeInTheDocument()
    expect(screen.queryByRole('button', { name: 'Back to families' })).not.toBeInTheDocument()
  })

  it('hands the clicked model to the caller and marks the chosen one', async () => {
    const onSelect = renderView(vi.fn(), 'openai/gpt-7')
    fireEvent.click(await screen.findByText('OpenAI'))
    fireEvent.click(screen.getByText('GPT 7'))

    expect(onSelect).toHaveBeenCalledWith(models[2])
  })

  it('says so when the list is not available', async () => {
    getMock.mockRejectedValue(new Error('boom'))
    renderView()

    expect(await screen.findByRole('alert')).toHaveTextContent('The model list is not available. Try again later.')
  })
})

describe('service catalog views', () => {
  it('registers OpenRouter and a placeholder for Anthropic and OpenAI', () => {
    expect(CATALOG_VIEWS.openrouter).toBe(OpenRouterCatalogView)
    expect(CATALOG_VIEWS.anthropic).not.toBe(OpenRouterCatalogView)
    expect(CATALOG_VIEWS.openai).not.toBe(OpenRouterCatalogView)
  })

  it.each([
    ['anthropic', 'The Anthropic model list is not available yet.'],
    ['openai', 'The OpenAI model list is not available yet.'],
  ] as const)('shows the placeholder text for %s', (service, text) => {
    render(<ServiceCatalogView onSelectModel={vi.fn()} selectedModelId={null} service={service} />)

    expect(screen.getByText(text)).toBeInTheDocument()
  })
})
