import { beforeAll, describe, expect, it, vi } from 'vitest'
import { render } from '@testing-library/react'
import type { ColDef } from 'ag-grid-community'
import i18n from '@/i18n'
import { aiAssistantCatalog } from '@/features/ai-assistant-settings/catalog/catalog-translations'
import { FamiliesGrid } from '@/features/ai-assistant-settings/catalog/families-grid'
import { ModelsGrid } from '@/features/ai-assistant-settings/catalog/models-grid'
import { ProviderGrid } from '@/features/ai-assistant-settings/provider-grid'
import { usageStatsEn, usageStatsIt } from '@/features/ai-assistant-settings/usage-stats-i18n'
import type { ModelDescriptor, ModelPrices, ModelProvider } from '@/features/ai-assistant-settings/contracts'

vi.mock('@/components/data-table/ag-grid-setup', () => ({ setupAgGrid: () => {} }))
vi.mock('@/features/appearance/ui-scale-context', () => ({ useUiScale: () => ({ factor: 1 }) }))
// The column choice is kept by the shared table's preferences; its own test is client-grid-columns-panel.test.tsx.
vi.mock('@/components/data-table/use-client-grid-columns', () => ({ useClientGridColumns: () => ({ loading: false, initialState: undefined, saveColumns: () => {} }) }))

let grid: { columnDefs: ColDef[]; sideBar?: { toolPanels: { id: string }[] } } = { columnDefs: [] }
vi.mock('ag-grid-react', () => ({
  AgGridReact: (props: typeof grid) => {
    grid = props
    return null
  },
}))

const prices: ModelPrices = { input: '1', output: '2', cache_read: '0.1', cache_write: null, reasoning: null }
const model: ModelDescriptor = {
  id: 'a/b', name: 'B', family: 'A', released_at: '2026-11-09T00:00:00+00:00', context_length: 1000, max_output_tokens: 100,
  inputs: ['text'], outputs: ['text'], reasoning_levels: ['low'], reasoning_default: null, reasoning_required: false,
  supports_tools: true, prices, tool_usage_7d: 5, trend_rank: 1,
}
const provider: ModelProvider = { name: 'P', tag: 'p', latency_ms: 1, throughput_tps: 1, uptime_pct: 99, quantization: null, zdr: false, prices }

const hiddenIds = () => grid.columnDefs.filter((column) => column.hide).map((column) => column.colId)
const visibleIds = () => grid.columnDefs.filter((column) => !column.hide).map((column) => column.colId)

describe('Columns panel on the catalog tables', () => {
  beforeAll(() => {
    i18n.addResourceBundle('en', 'aiAssistantCatalog', aiAssistantCatalog.en, true, true)
    i18n.addResourceBundle('en', 'aiAssistantUsage', usageStatsEn, true, true)
    i18n.addResourceBundle('it', 'aiAssistantUsage', usageStatsIt, true, true)
  })

  it('models: panel on, name, output, input, context, input and output prices and release visible; the rest hidden', () => {
    render(<ModelsGrid label="m" models={[model]} onSelectModel={() => {}} selectedModelId={null} requirePrice={false} showFamily={false} showUsage />)
    expect(grid.sideBar?.toolPanels.map((panel) => panel.id)).toEqual(['columns'])
    expect(visibleIds()).toEqual(['name', 'released_at', 'context_length', 'price_input', 'price_output', 'inputs', 'outputs'])
    expect(hiddenIds().sort()).toEqual(['max_output_tokens', 'price_cache_read', 'reasoning_levels', 'tool_usage_7d', 'trend_rank'].sort())
  })

  it('models: every price column is defined even when no model has a price, hidden so the panel can add it; the name cannot be hidden', () => {
    const unpriced = { ...model, prices: { input: null, output: null, cache_read: null, cache_write: null, reasoning: null } }
    render(<ModelsGrid label="m" models={[unpriced]} onSelectModel={() => {}} selectedModelId={null} requirePrice={false} showFamily={false} showUsage={false} />)
    const ids = grid.columnDefs.map((column) => column.colId)
    expect(ids).toEqual(expect.arrayContaining(['price_input', 'price_output', 'price_cache_read']))
    expect(hiddenIds()).toEqual(expect.arrayContaining(['price_input', 'price_output', 'price_cache_read']))
    expect(grid.columnDefs.find((column) => column.colId === 'name')?.suppressColumnsToolPanel).toBe(true)
  })

  it('families and providers: panel on, every column visible', () => {
    render(<FamiliesGrid families={[{ name: 'A', model_count: 1, latest_release_at: null }]} onOpenFamily={() => {}} />)
    expect(grid.sideBar?.toolPanels.map((panel) => panel.id)).toEqual(['columns'])
    expect(hiddenIds()).toEqual([])

    render(<ProviderGrid onChange={() => {}} preferred={null} providers={[provider]} speed="available" />)
    expect(grid.sideBar?.toolPanels.map((panel) => panel.id)).toEqual(['columns'])
    expect(hiddenIds()).toEqual([])
  })
})
