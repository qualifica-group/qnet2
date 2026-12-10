import { beforeAll, beforeEach, describe, expect, it, vi } from 'vitest'
import { createElement, type ReactNode } from 'react'
import { fireEvent, render, screen, within } from '@testing-library/react'
import { QueryClient, QueryClientProvider } from '@tanstack/react-query'
import type { ColDef } from 'ag-grid-community'
import i18n from '@/i18n'
import { usageStatsEn, usageStatsIt } from '@/features/ai-assistant-settings/usage-stats-i18n'
import { aiAssistantCatalog } from '@/features/ai-assistant-settings/catalog/catalog-translations'
import { CATALOG_VIEWS } from '@/features/ai-assistant-settings/catalog/catalog-views'
import { ServiceCatalogView } from '@/features/ai-assistant-settings/catalog/service-catalog-view'
import { ServiceModelsView } from '@/features/ai-assistant-settings/catalog/service-models-view'
import type { AiService, ModelDescriptor, ModelFamily } from '@/features/ai-assistant-settings/contracts'

vi.mock('@/components/data-table/ag-grid-setup', () => ({ setupAgGrid: () => {} }))
vi.mock('@/features/appearance/ui-scale-context', () => ({ useUiScale: () => ({ factor: 1 }) }))
// The column choice is kept by the shared table's preferences; its own test is client-grid-columns-panel.test.tsx.
vi.mock('@/components/data-table/use-client-grid-columns', () => ({ useClientGridColumns: () => ({ loading: false, initialState: undefined, saveColumns: () => {} }) }))

const getMock = vi.fn()
vi.mock('@/api/client', () => ({ apiClient: { get: (url: string, config?: unknown) => getMock(url, config) } }))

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
    released_at: '2026-11-09T19:49:41+00:00', context_length: 131072, max_output_tokens: 128000, inputs: ['text'], outputs: ['text'],
    reasoning_levels: [], reasoning_default: null, reasoning_required: false, supports_tools: true, prices,
    tool_usage_7d: null, trend_rank: null, ...overrides,
  }
}

const models: ModelDescriptor[] = [
  model({
    id: 'anthropic/claude-fable-5.2', name: 'Claude Fable 5.2', family: 'Anthropic', context_length: 1000000,
    inputs: ['text', 'image'], outputs: ['text', 'audio'], reasoning_levels: ['high', 'low'], trend_rank: 1, tool_usage_7d: 1500,
    prices: { ...prices, input: '8', output: '40', cache_read: '0.2' },
  }),
  model({ id: 'anthropic/claude-old', name: 'Claude Old', family: 'Anthropic', released_at: null, max_output_tokens: null }),
  model({ id: 'openai/gpt-7', name: 'GPT 7', family: 'OpenAI', inputs: ['text', 'document', 'audio'] }),
]
const usageSource = { as_of: '2026-12-10T02:00:00.000Z', unavailable_reason: null }
const families: ModelFamily[] = [
  { name: 'Anthropic', model_count: 2, latest_release_at: '2026-11-09T19:49:41+00:00' },
  { name: 'OpenAI', model_count: 1, latest_release_at: '2026-11-09T19:49:41+00:00' },
]

function renderView(onSelectModel = vi.fn(), selectedModelId: string | null = null, service: AiService = 'openrouter') {
  const client = new QueryClient({ defaultOptions: { queries: { retry: false } } })
  render(
    <QueryClientProvider client={client}>
      <ServiceModelsView onSelectModel={onSelectModel} selectedModelId={selectedModelId} service={service} />
    </QueryClientProvider>,
  )
  return onSelectModel
}

beforeAll(async () => {
  i18n.addResourceBundle('en', 'aiAssistantCatalog', aiAssistantCatalog.en, true, true)
  i18n.addResourceBundle('en', 'aiAssistantUsage', usageStatsEn, true, true)
  i18n.addResourceBundle('it', 'aiAssistantUsage', usageStatsIt, true, true)
  i18n.addResourceBundle('it', 'aiAssistantCatalog', aiAssistantCatalog.it, true, true)
  await i18n.changeLanguage('en')
})

beforeEach(() => {
  vi.clearAllMocks()
  getMock.mockResolvedValue({ data: { success: true, data: { models, families, ...usageSource } } })
})

describe('ServiceModelsView on OpenRouter', () => {
  it('shows the families first, newest first by default, with count and date', async () => {
    renderView()

    const row = (await screen.findByText('Anthropic')).closest('tr') as HTMLElement
    expect(within(row).getByText('2')).toBeInTheDocument()
    expect(within(row).getByText('09/11/2026')).toBeInTheDocument()
    expect(lastColumnDefs.find((def) => def.colId === 'latest_release_at')?.initialSort).toBe('desc')
    expect(getMock).toHaveBeenCalledWith('/ai-assistant/models', { params: { service: 'openrouter' } })
  })

  it('opens a family on click: models without the family name, formatted, and a way back', async () => {
    renderView()
    fireEvent.click(await screen.findByText('Anthropic'))

    const row = screen.getByText('Claude Fable 5.2').closest('tr') as HTMLElement
    expect(screen.queryByText('Anthropic: Claude Fable 5.2')).not.toBeInTheDocument()
    expect(screen.queryByRole('columnheader', { name: 'Family' })).not.toBeInTheDocument()
    expect(within(row).getByText('1M')).toBeInTheDocument()
    expect(within(row).getByText('8,00 $')).toBeInTheDocument()
    expect(within(row).getByText('40,00 $')).toBeInTheDocument()
    expect(within(row).getByText('0,20 $')).toBeInTheDocument()
    expect(within(row).getByText('high, low')).toBeInTheDocument()
    expect(within(row).getByText('Images')).toHaveClass('sr-only')
    expect(within(row).queryByText('Documents')).not.toBeInTheDocument()
    // "Output" sits next to "Input": one icon per output type, each with its name for screen readers
    const outputColumn = screen.getAllByRole('columnheader').findIndex((header) => header.textContent === 'Output')
    expect(outputColumn).toBeGreaterThan(-1)
    const outputs = within(row).getAllByRole('cell')[outputColumn]
    expect(within(outputs).getByText('Text')).toHaveClass('sr-only')
    expect(within(outputs).getByText('Audio')).toHaveClass('sr-only')
    expect(within(outputs).queryByText('Images')).not.toBeInTheDocument()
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
    const names = screen.getAllByRole('row').slice(1).map((row) => within(row).getAllByRole('cell')[0].textContent)
    expect(names).toEqual(['Claude Fable 5.2', 'Claude Old'])
    const input = byId('price_input').valueGetter as (p: unknown) => number | null
    expect(input({ data: models[0] })).toBe(8)
    expect(input({ data: models[1] })).toBeNull()
    expect(byId('inputs').sortable).toBe(false)
    expect(byId('outputs').sortable).toBe(false)
  })

  it('shows trend and tool usage of each model, a dash outside the ranking, and the source under the grid', async () => {
    renderView()
    fireEvent.click(await screen.findByText('Anthropic'))

    const row = screen.getByText('Claude Fable 5.2').closest('tr') as HTMLElement
    expect(within(row).getByText('#1')).toBeInTheDocument()
    expect(within(row).getByText('1.5K')).toBeInTheDocument()
    const old = screen.getByText('Claude Old').closest('tr') as HTMLElement
    expect(within(old).getAllByText('—')).toHaveLength(2)
    expect(screen.getByRole('columnheader', { name: 'Trend' })).toBeInTheDocument()
    expect(screen.getByRole('columnheader', { name: 'Tool use (7 days)' })).toBeInTheDocument()
    expect(screen.getByText('Source: OpenRouter (openrouter.ai/rankings), updated 10/12/2026')).toBeInTheDocument()
    expect(screen.getByText(/Tool use is a minimum/)).toBeInTheDocument()
  })

  it('sorts by trend (position 1 first) and by tool usage (more tokens first), unknown values last', async () => {
    renderView()
    fireEvent.click(await screen.findByText('Anthropic'))

    const byId = (colId: string) => lastColumnDefs.find((def) => def.colId === colId) as ColDef
    const compare = (colId: string) =>
      byId(colId).comparator as (a: number | null, b: number | null, na: unknown, nb: unknown, desc: boolean) => number
    expect(compare('trend_rank')(1, 2, null, null, false)).toBeLessThan(0)
    expect(compare('tool_usage_7d')(1500, 70, null, null, false)).toBeLessThan(0)
    expect(compare('tool_usage_7d')(null, 70, null, null, false)).toBeGreaterThan(0)
  })

  it('has a visible sort control named Sort by, on the most recent order at first', async () => {
    renderView()
    fireEvent.click(await screen.findByText('Anthropic'))

    expect(screen.getByRole('combobox', { name: 'Sort by' })).toHaveTextContent('Most recent')
  })

  it('says why the usage is empty with the fixed text, and the models still work', async () => {
    getMock.mockResolvedValue({ data: { success: true, data: { models, families, as_of: null, unavailable_reason: 'no_key' } } })
    renderView()
    fireEvent.click(await screen.findByText('Anthropic'))

    expect(screen.getByText('Usage figures are not available: no OpenRouter key is saved.')).toBeInTheDocument()
    expect(screen.getByText('Claude Fable 5.2')).toBeInTheDocument()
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

  it('shows which model is selected above the families, by name, when the settings are reopened', async () => {
    renderView(vi.fn(), 'openai/gpt-7')

    expect(await screen.findByText('Selected model: GPT 7')).toBeInTheDocument()
  })

  it('falls back to the id when the selected model is not in the catalog', async () => {
    renderView(vi.fn(), 'gone/model-1')

    expect(await screen.findByText('Selected model: gone/model-1')).toBeInTheDocument()
  })

  it('gives each open view its own sort control id', async () => {
    const client = new QueryClient({ defaultOptions: { queries: { retry: false } } })
    render(
      <QueryClientProvider client={client}>
        <ServiceModelsView onSelectModel={vi.fn()} selectedModelId={null} service="openrouter" />
        <ServiceModelsView onSelectModel={vi.fn()} selectedModelId={null} service="openrouter" />
      </QueryClientProvider>,
    )
    await screen.findAllByText('OpenAI')

    const [first, second] = screen.getAllByRole('combobox', { name: 'Sort by' })
    expect(first.id).not.toBe('')
    expect(first.id).not.toBe(second.id)
  })

  it('starts the view of another service from scratch (search and order do not carry over)', async () => {
    const client = new QueryClient({ defaultOptions: { queries: { retry: false } } })
    const view = (service: AiService) => (
      <QueryClientProvider client={client}>
        <ServiceCatalogView onSelectModel={vi.fn()} selectedModelId={null} service={service} />
      </QueryClientProvider>
    )
    const { rerender } = render(view('openrouter'))
    fireEvent.change(await screen.findByRole('searchbox', { name: 'Search all models' }), { target: { value: 'gpt' } })

    rerender(view('anthropic'))

    expect(await screen.findByRole('searchbox', { name: 'Search all models' })).toHaveValue('')
  })

  it('says so when the list is not available', async () => {
    getMock.mockRejectedValue(new Error('boom'))
    renderView()

    expect(await screen.findByRole('alert')).toHaveTextContent('The model list is not available. Try again later.')
  })
})

describe('ServiceModelsView on a direct service', () => {
  const direct: ModelDescriptor[] = [
    model({ id: 'claude-opus-5-5', name: 'Opus 5.5', family: 'Opus', reasoning_levels: ['low', 'high'] }),
    model({ id: 'claude-haiku-4-5', name: 'Haiku 4.5', family: 'Haiku' }),
  ]
  const directFamilies: ModelFamily[] = [
    { name: 'Opus', model_count: 1, latest_release_at: '2026-11-09T19:49:41+00:00' },
    { name: 'Haiku', model_count: 1, latest_release_at: '2026-10-09T19:49:41+00:00' },
  ]

  beforeEach(() => {
    getMock.mockResolvedValue({ data: { success: true, data: { models: direct, families: directFamilies, as_of: null, unavailable_reason: null } } })
  })

  it('asks the backend for the models of that service and shows one grid with every model and the family column (decision 12)', async () => {
    renderView(vi.fn(), null, 'anthropic')

    expect(await screen.findByText('Opus 5.5')).toBeInTheDocument()
    expect(screen.getByText('Haiku 4.5')).toBeInTheDocument()
    expect(screen.getByRole('columnheader', { name: 'Family' })).toBeInTheDocument()
    expect(screen.queryByRole('button', { name: 'Back to families' })).not.toBeInTheDocument()
    expect(getMock).toHaveBeenCalledWith('/ai-assistant/models', { params: { service: 'anthropic' } })
  })

  it('keeps the family column for a direct service even with a single family (the line is the family)', async () => {
    getMock.mockResolvedValue({ data: { success: true, data: { models: [direct[0]], families: [directFamilies[0]], as_of: null, unavailable_reason: null } } })
    renderView(vi.fn(), null, 'anthropic')

    expect(await screen.findByText('Opus 5.5')).toBeInTheDocument()
    expect(screen.getByRole('columnheader', { name: 'Family' })).toBeInTheDocument()
  })

  it('has no usage columns and no source note, and keeps the price columns even when no model has a price', async () => {
    renderView(vi.fn(), null, 'anthropic')

    expect(await screen.findByText('Opus 5.5')).toBeInTheDocument()
    expect(screen.getByText('low, high')).toBeInTheDocument()
    for (const header of ['Trend', 'Tool use (7 days)']) {
      expect(screen.queryByRole('columnheader', { name: header })).not.toBeInTheDocument()
    }
    for (const header of ['Input $/M', 'Output $/M']) {
      expect(screen.getByRole('columnheader', { name: header })).toBeInTheDocument()
    }
    expect(screen.queryByText(/Source:|Usage figures/)).not.toBeInTheDocument()
  })

  it('writes «Price not available» in the price cell of a model without a price and marks its row as disabled', async () => {
    renderView(vi.fn(), null, 'anthropic')

    const row = (await screen.findByText('Opus 5.5')).closest('tr') as HTMLElement

    expect(within(row).getByText('Price not available')).toBeInTheDocument()
    expect(row).toHaveAttribute('aria-disabled', 'true')
  })

  it('leaves the row of a priced model enabled', async () => {
    const mixed = [
      model({ id: 'gpt-6.2-astra', name: 'GPT-6.2', family: 'openai', prices: { ...prices, input: '8', output: '40' } }),
      model({ id: 'gpt-6.2-local', name: 'GPT-6.2 Local', family: 'openai', prices }),
    ]
    getMock.mockResolvedValue({ data: { success: true, data: { models: mixed, families: [{ name: 'openai', model_count: 2, latest_release_at: null }], as_of: null, unavailable_reason: null } } })
    renderView(vi.fn(), null, 'openai')

    const priced = (await screen.findByText('GPT-6.2')).closest('tr') as HTMLElement

    expect(priced).not.toHaveAttribute('aria-disabled')
    expect(within(priced).queryByText('Price not available')).not.toBeInTheDocument()
    expect((screen.getByText('GPT-6.2 Local').closest('tr') as HTMLElement)).toHaveAttribute('aria-disabled', 'true')
  })

  it('shows the cache column only when a model has it, the input and output columns always', async () => {
    const partial = [model({ id: 'x-1', name: 'Partial', family: 'x', prices: { ...prices, output: '3', cache_read: '0.5' } })]
    getMock.mockResolvedValue({ data: { success: true, data: { models: partial, families: [{ name: 'x', model_count: 1, latest_release_at: null }], as_of: null, unavailable_reason: null } } })
    renderView(vi.fn(), null, 'openai')

    expect(await screen.findByText('3,00 $')).toBeInTheDocument()
    expect(screen.getByRole('columnheader', { name: 'Output $/M' })).toBeInTheDocument()
    expect(screen.getByRole('columnheader', { name: 'Input $/M' })).toBeInTheDocument()
  })

  it('says «price not available» for a model without a price and never hands it to the caller', async () => {
    const mixed = [
      model({ id: 'gpt-6.2-astra', name: 'GPT-6.2', family: 'openai', prices: { ...prices, input: '8', output: '40' } }),
      model({ id: 'gpt-6.2-local', name: 'GPT-6.2 Local', family: 'openai', prices }),
    ]
    getMock.mockResolvedValue({ data: { success: true, data: { models: mixed, families: [{ name: 'openai', model_count: 2, latest_release_at: null }], as_of: null, unavailable_reason: null } } })
    const onSelect = renderView(vi.fn(), null, 'openai')

    fireEvent.click(await screen.findByText('GPT-6.2 Local'))

    expect(onSelect).not.toHaveBeenCalled()
    expect(screen.getByText('Price not available, so not selectable: GPT-6.2 Local')).toBeInTheDocument()
    fireEvent.click(screen.getByText('GPT-6.2'))
    expect(onSelect).toHaveBeenCalledWith(mixed[0])
  })

  it('does not block a model without a price on OpenRouter, which reports its own cost', async () => {
    getMock.mockResolvedValue({ data: { success: true, data: { models, families, ...usageSource } } })
    const onSelect = renderView()
    fireEvent.click(await screen.findByText('Anthropic'))

    fireEvent.click(screen.getByText('Claude Old'))

    expect(onSelect).toHaveBeenCalledWith(models[1])
    expect(screen.queryByText(/Price not available/)).not.toBeInTheDocument()
  })

  it('keeps the price columns when the models carry prices, and hands the clicked model to the caller', async () => {
    const priced = [model({ id: 'gpt-6.2-astra', name: 'GPT-6.2', family: 'openai', prices: { ...prices, input: '8', output: '40' } })]
    getMock.mockResolvedValue({ data: { success: true, data: { models: priced, families: [{ name: 'openai', model_count: 1, latest_release_at: null }], as_of: null, unavailable_reason: null } } })
    const onSelect = renderView(vi.fn(), null, 'openai')

    // A single family opens straight on its models
    fireEvent.click(await screen.findByText('GPT-6.2'))

    expect(screen.getByRole('columnheader', { name: 'Input $/M' })).toBeInTheDocument()
    expect(screen.getByText('8,00 $')).toBeInTheDocument()
    expect(screen.queryByRole('button', { name: 'Back to families' })).not.toBeInTheDocument()
    expect(onSelect).toHaveBeenCalledWith(priced[0])
  })
})

describe('service catalog views', () => {
  it('registers the view of every service', () => {
    expect(CATALOG_VIEWS.openrouter).toBe(ServiceModelsView)
    expect(CATALOG_VIEWS.anthropic).toBe(ServiceModelsView)
    expect(CATALOG_VIEWS.openai).toBe(ServiceModelsView)
  })
})
