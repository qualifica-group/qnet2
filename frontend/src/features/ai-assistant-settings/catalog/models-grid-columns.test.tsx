import { fireEvent, render, screen, waitFor } from '@testing-library/react'
import { beforeAll, beforeEach, describe, expect, it } from 'vitest'
import i18n from '@/i18n'
import { UiScaleContext } from '@/features/appearance/ui-scale-context'
import { AuthContext, type AuthContextValue } from '@/features/auth/auth-context'
import { aiAssistantCatalog } from '@/features/ai-assistant-settings/catalog/catalog-translations'
import { ModelsGrid } from '@/features/ai-assistant-settings/catalog/models-grid'
import { usageStatsEn, usageStatsIt } from '@/features/ai-assistant-settings/usage-stats-i18n'
import type { ModelDescriptor } from '@/features/ai-assistant-settings/contracts'
import { clientGridColumnsKey } from '@/features/table/client-grid-columns-storage'

const SCALE = { scale: 50, factor: 1, setScale: () => {} }
const AUTH = { user: { id: 7 } } as unknown as AuthContextValue
const KEY = clientGridColumnsKey(7, 'ai-models')
const model: ModelDescriptor = {
  id: 'a/b', name: 'B', family: 'A', released_at: null, context_length: 1000, max_output_tokens: 100,
  inputs: ['text'], outputs: ['text'], reasoning_levels: [], reasoning_default: null, reasoning_required: false,
  supports_tools: true, prices: { input: null, output: null, cache_read: null, cache_write: null, reasoning: null }, tool_usage_7d: null, trend_rank: null,
}

function Grid() {
  return (
    <AuthContext.Provider value={AUTH}>
      <UiScaleContext.Provider value={SCALE}>
        <ModelsGrid label="m" models={[model]} onSelectModel={() => {}} selectedModelId={null} requirePrice={false} showFamily={false} showUsage={false} />
      </UiScaleContext.Provider>
    </AuthContext.Provider>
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
    window.localStorage.clear()
  })

  it('offers a price no model has, keeps the name, and remembers the choice after a new mount', async () => {
    const first = render(<Grid />)
    await screen.findByRole('columnheader', { name: 'Modello' })
    expect(headers()).not.toContain('Input $/M')

    fireEvent.click(first.container.querySelector('.ag-side-button button') as HTMLElement)
    fireEvent.click(await screen.findByRole('checkbox', { name: /visibilit/i }))
    await waitFor(() => expect(JSON.parse(window.localStorage.getItem(KEY) ?? '{}').hidden).toEqual([]))
    expect(await screen.findByRole('columnheader', { name: 'Input $/M' })).toBeInTheDocument()
    expect(screen.getByRole('columnheader', { name: 'Modello' })).toBeInTheDocument()

    first.unmount()
    render(<Grid />)
    expect(await screen.findByRole('columnheader', { name: 'Input $/M' })).toBeInTheDocument()
    expect(screen.getByRole('columnheader', { name: 'Lettura cache $/M' })).toBeInTheDocument()
  })
})
