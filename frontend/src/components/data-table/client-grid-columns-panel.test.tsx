import type { ReactNode } from 'react'
import { fireEvent, render, screen, waitFor } from '@testing-library/react'
import { QueryClient, QueryClientProvider } from '@tanstack/react-query'
import type { ColDef, GridApi, GridReadyEvent } from 'ag-grid-community'
import { beforeEach, describe, expect, it, vi } from 'vitest'
import '@/i18n'
import { ClientGrid } from '@/components/data-table/client-grid'
import { UiScaleContext } from '@/features/appearance/ui-scale-context'
import { fetchTableConfig, saveTablePreferences } from '@/features/table/api'
import type { ColumnPreferenceInput, TableConfig } from '@/features/table/types'

const SCALE = { scale: 50, factor: 1, setScale: () => {} }
const COLUMNS: ColDef<{ id: string }>[] = [
  { colId: 'name', headerName: 'Name', field: 'id' },
  { colId: 'output', headerName: 'Output', field: 'id' },
  { colId: 'cache', headerName: 'Cache', field: 'id', hide: true },
]
const DOMAIN = 'models'

// The server of the shared table: one saved layout per domain, merged over the default columns.
const saved = new Map<string, ColumnPreferenceInput[]>()
vi.mock('@/features/table/api', () => ({
  fetchTableConfig: vi.fn(),
  saveTablePreferences: vi.fn(),
  resetTablePreferences: vi.fn(),
}))

function configOf(domain: string): TableConfig {
  const layout = saved.get(domain)
  const defaults = [
    { id: 'name', visible: true },
    { id: 'output', visible: true },
    { id: 'cache', visible: false },
  ]
  const columns = defaults.map((column, index) => ({ ...column, ...layout?.find((item) => item.id === column.id), order: layout?.find((item) => item.id === column.id)?.order ?? index }))
  return { columns: columns.sort((a, b) => a.order - b.order), customized: layout !== undefined } as unknown as TableConfig
}

function Providers({ children }: { children: ReactNode }) {
  return (
    <QueryClientProvider client={new QueryClient({ defaultOptions: { queries: { retry: false } } })}>
      <UiScaleContext.Provider value={SCALE}>{children}</UiScaleContext.Provider>
    </QueryClientProvider>
  )
}

let api: GridApi | null = null

function Grid({ columnsPanel }: { columnsPanel?: { domain: string } }) {
  return (
    <Providers>
      <ClientGrid
        columnDefs={COLUMNS}
        columnsPanel={columnsPanel}
        getRowId={(row) => row.id}
        rowData={[{ id: 'a' }]}
        onGridReady={(event: GridReadyEvent) => {
          api = event.api
        }}
      />
    </Providers>
  )
}

async function gridOf() {
  await waitFor(() => expect(api).not.toBeNull())
  return api as unknown as GridApi
}

const visibleIds = (grid: GridApi) =>
  grid.getColumnState().filter((column) => !column.hide).map((column) => column.colId)

/**
 * The person's click on the panel's «toggle all columns» box. The per-column list is virtualised and
 * stays empty in jsdom, and the public api cannot say a change came from the panel.
 */
async function toggleAllInPanel(grid: GridApi) {
  grid.openToolPanel('columns')
  fireEvent.click(await screen.findByRole('checkbox', { name: /visibilit/i }))
}

describe('ClientGrid columns panel', () => {
  beforeEach(() => {
    saved.clear()
    api = null
    vi.mocked(fetchTableConfig).mockImplementation(async (domain) => configOf(domain))
    vi.mocked(saveTablePreferences).mockImplementation(async (domain, columns) => {
      saved.set(domain, columns)
      return configOf(domain)
    })
  })

  it('has no side bar and asks the server for nothing without the option', async () => {
    render(<Grid />)
    const grid = await gridOf()
    expect(grid.getSideBar()).toBeUndefined()
    expect(visibleIds(grid)).toEqual(['name', 'output'])
    expect(fetchTableConfig).not.toHaveBeenCalled()
  })

  it('offers the Columns panel and keeps the default visible and hidden columns', async () => {
    render(<Grid columnsPanel={{ domain: DOMAIN }} />)
    const grid = await gridOf()
    expect(grid.getSideBar()?.toolPanels?.map((panel) => (typeof panel === 'string' ? panel : panel.id))).toEqual(['columns'])
    expect(visibleIds(grid)).toEqual(['name', 'output'])
  })

  it('opens on defaults when the server cannot be read', async () => {
    vi.mocked(fetchTableConfig).mockRejectedValue(new Error('forbidden'))
    render(<Grid columnsPanel={{ domain: DOMAIN }} />)
    expect(visibleIds(await gridOf())).toEqual(['name', 'output'])
  })

  it('restores and removes columns, saves them for the person, and restores them after a new mount', async () => {
    const first = render(<Grid columnsPanel={{ domain: DOMAIN }} />)
    const grid = await gridOf()
    // With one column hidden by default, the box shows them all.
    await toggleAllInPanel(grid)
    expect(visibleIds(grid)).toEqual(['name', 'output', 'cache'])
    await waitFor(() => expect(saveTablePreferences).toHaveBeenCalledTimes(1))
    expect(saved.get(DOMAIN)?.map((column) => [column.id, column.visible])).toEqual([['name', true], ['output', true], ['cache', true]])
    expect(saved.get(DOMAIN)?.every((column) => column.width === undefined)).toBe(true)

    first.unmount()
    api = null
    const second = render(<Grid columnsPanel={{ domain: DOMAIN }} />)
    const remounted = await gridOf()
    expect(visibleIds(remounted)).toEqual(['name', 'output', 'cache'])

    await toggleAllInPanel(remounted)
    expect(visibleIds(remounted)).toEqual([])
    await waitFor(() => expect(saved.get(DOMAIN)?.every((column) => !column.visible)).toBe(true))
    second.unmount()
    api = null
    render(<Grid columnsPanel={{ domain: DOMAIN }} />)
    expect(visibleIds(await gridOf())).toEqual([])
  })

  it('saves nothing when the grid itself hides a column after new column definitions', async () => {
    const withColumns = (columnDefs: ColDef<{ id: string }>[]) => (
      <Providers>
        <ClientGrid
          columnDefs={columnDefs}
          columnsPanel={{ domain: DOMAIN }}
          getRowId={(row) => row.id}
          rowData={[{ id: 'a' }]}
          onGridReady={(event: GridReadyEvent) => {
            api = event.api
          }}
        />
      </Providers>
    )
    vi.mocked(saveTablePreferences).mockClear()
    const view = render(withColumns(COLUMNS))
    const grid = await gridOf()
    view.rerender(withColumns(COLUMNS.map((column) => (column.colId === 'output' ? { ...column, hide: true } : column))))
    await waitFor(() => expect(visibleIds(grid)).toEqual(['name']))
    expect(saveTablePreferences).not.toHaveBeenCalled()
  })

  it('keeps a separate choice for each grid domain', async () => {
    const first = render(<Grid columnsPanel={{ domain: DOMAIN }} />)
    await toggleAllInPanel(await gridOf())
    await waitFor(() => expect(saved.has(DOMAIN)).toBe(true))
    first.unmount()
    api = null
    render(<Grid columnsPanel={{ domain: 'families' }} />)
    expect(visibleIds(await gridOf())).toEqual(['name', 'output'])
  })
})
