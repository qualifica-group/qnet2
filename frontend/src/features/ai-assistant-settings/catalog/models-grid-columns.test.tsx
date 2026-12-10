import { fireEvent, render, screen, waitFor } from '@testing-library/react'
import { QueryClient, QueryClientProvider } from '@tanstack/react-query'
import { beforeAll, beforeEach, describe, expect, it, vi } from 'vitest'
import i18n from '@/i18n'
import { UiScaleContext } from '@/features/appearance/ui-scale-context'
import { aiAssistantCatalog } from '@/features/ai-assistant-settings/catalog/catalog-translations'
import { ModelsGrid } from '@/features/ai-assistant-settings/catalog/models-grid'
import { usageStatsEn, usageStatsIt } from '@/features/ai-assistant-settings/usage-stats-i18n'
import type { ModelDescriptor } from '@/features/ai-assistant-settings/contracts'
import { fetchTableConfig, saveTablePreferences } from '@/features/table/api'
import type { ColumnPreferenceInput, TableConfig } from '@/features/table/types'

const SCALE = { scale: 50, factor: 1, setScale: () => {} }
const DOMAIN = 'ai-assistant-models'
const COLUMN_IDS = ['family', 'name', 'released_at', 'context_length', 'max_output_tokens', 'price_input', 'price_output', 'price_cache_read', 'inputs', 'outputs', 'reasoning_levels', 'trend_rank', 'tool_usage_7d']
const HIDDEN_BY_DEFAULT = ['max_output_tokens', 'price_cache_read', 'reasoning_levels', 'trend_rank', 'tool_usage_7d']

// The server of the shared table: the person's saved layout, merged over the domain's default columns.
let saved: ColumnPreferenceInput[] | undefined
vi.mock('@/features/table/api', () => ({ fetchTableConfig: vi.fn(), saveTablePreferences: vi.fn(), resetTablePreferences: vi.fn() }))

function configOfSaved(): TableConfig {
  const columns = COLUMN_IDS.map((id, index) => {
    const override = saved?.find((column) => column.id === id)
    return { id, visible: override?.visible ?? !HIDDEN_BY_DEFAULT.includes(id), order: override?.order ?? index }
  })
  return { columns: columns.sort((a, b) => a.order - b.order), customized: saved !== undefined } as unknown as TableConfig
}
const model: ModelDescriptor = {
  id: 'a/b', name: 'B', family: 'A', released_at: null, context_length: 1000, max_output_tokens: 100,
  inputs: ['text'], outputs: ['text'], reasoning_levels: [], reasoning_default: null, reasoning_required: false,
  supports_tools: true, prices: { input: null, output: null, cache_read: null, cache_write: null, reasoning: null }, tool_usage_7d: null, trend_rank: null,
}

function Grid() {
  return (
    <QueryClientProvider client={new QueryClient({ defaultOptions: { queries: { retry: false } } })}>
      <UiScaleContext.Provider value={SCALE}>
        <ModelsGrid label="m" models={[model]} onSelectModel={() => {}} selectedModelId={null} requirePrice={false} showFamily={false} showUsage={false} />
      </UiScaleContext.Provider>
    </QueryClientProvider>
  )
}

const headers = () => screen.queryAllByRole('columnheader').map((header) => header.textContent)

describe('ModelsGrid columns panel on the real grid', () => {
  beforeAll(() => {
    i18n.addResourceBundle('en', 'aiAssistantCatalog', aiAssistantCatalog.en, true, true)
    i18n.addResourceBundle('en', 'aiAssistantUsage', usageStatsEn, true, true)
    i18n.addResourceBundle('it', 'aiAssistantUsage', usageStatsIt, true, true)
  })
  beforeEach(() => {
    saved = undefined
    vi.mocked(fetchTableConfig).mockImplementation(async () => configOfSaved())
    vi.mocked(saveTablePreferences).mockImplementation(async (_domain, columns) => {
      saved = columns
      return configOfSaved()
    })
  })

  it('offers a price no model has, keeps the name, and remembers the choice of the person after a new mount, from the server', async () => {
    const first = render(<Grid />)
    await screen.findByRole('columnheader', { name: 'Modello' })
    expect(headers()).not.toContain('Input $/M')

    fireEvent.click(first.container.querySelector('.ag-side-button button') as HTMLElement)
    fireEvent.click(await screen.findByRole('checkbox', { name: /visibilit/i }))
    await waitFor(() => expect(saved?.every((column) => column.visible)).toBe(true))
    expect(saveTablePreferences).toHaveBeenCalledWith(DOMAIN, expect.any(Array), undefined)
    expect(await screen.findByRole('columnheader', { name: 'Input $/M' })).toBeInTheDocument()
    expect(screen.getByRole('columnheader', { name: 'Modello' })).toBeInTheDocument()

    first.unmount()
    render(<Grid />)
    expect(await screen.findByRole('columnheader', { name: 'Input $/M' })).toBeInTheDocument()
    expect(screen.getByRole('columnheader', { name: 'Lettura cache $/M' })).toBeInTheDocument()
  })
})
