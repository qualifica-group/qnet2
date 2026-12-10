import type { ReactNode } from 'react'
import { fireEvent, render, screen, waitFor } from '@testing-library/react'
import type { ColDef, GridApi, GridReadyEvent } from 'ag-grid-community'
import { beforeEach, describe, expect, it } from 'vitest'
import '@/i18n'
import { ClientGrid } from '@/components/data-table/client-grid'
import { UiScaleContext } from '@/features/appearance/ui-scale-context'
import { AuthContext, type AuthContextValue } from '@/features/auth/auth-context'
import { clientGridColumnsKey } from '@/features/table/client-grid-columns-storage'

const SCALE = { scale: 50, factor: 1, setScale: () => {} }
const AUTH = { user: { id: 7 } } as unknown as AuthContextValue
const COLUMNS: ColDef<{ id: string }>[] = [
  { colId: 'name', headerName: 'Name', field: 'id' },
  { colId: 'output', headerName: 'Output', field: 'id' },
  { colId: 'cache', headerName: 'Cache', field: 'id', hide: true },
]
const KEY = clientGridColumnsKey(7, 'models')

function Providers({ children }: { children: ReactNode }) {
  return (
    <AuthContext.Provider value={AUTH}>
      <UiScaleContext.Provider value={SCALE}>{children}</UiScaleContext.Provider>
    </AuthContext.Provider>
  )
}

let api: GridApi | null = null

function Grid({ columnsPanel }: { columnsPanel?: { storageKey: string } }) {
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
    window.localStorage.clear()
    api = null
  })

  it('has no side bar without the option', async () => {
    render(<Grid />)
    const grid = await gridOf()
    expect(grid.getSideBar()).toBeUndefined()
    expect(visibleIds(grid)).toEqual(['name', 'output'])
  })

  it('offers the Columns panel and keeps the default visible and hidden columns', async () => {
    render(<Grid columnsPanel={{ storageKey: 'models' }} />)
    const grid = await gridOf()
    expect(grid.getSideBar()?.toolPanels?.map((panel) => (typeof panel === 'string' ? panel : panel.id))).toEqual(['columns'])
    expect(visibleIds(grid)).toEqual(['name', 'output'])
  })

  it('restores and removes columns, and remembers the choice after a new mount', async () => {
    const first = render(<Grid columnsPanel={{ storageKey: 'models' }} />)
    const grid = await gridOf()
    // With one column hidden by default, the box shows them all.
    await toggleAllInPanel(grid)
    expect(visibleIds(grid)).toEqual(['name', 'output', 'cache'])
    await waitFor(() => expect(JSON.parse(window.localStorage.getItem(KEY) ?? '{}').hidden).toEqual([]))

    first.unmount()
    api = null
    const second = render(<Grid columnsPanel={{ storageKey: 'models' }} />)
    const remounted = await gridOf()
    expect(visibleIds(remounted)).toEqual(['name', 'output', 'cache'])

    await toggleAllInPanel(remounted)
    expect(visibleIds(remounted)).toEqual([])
    await waitFor(() => expect(JSON.parse(window.localStorage.getItem(KEY) ?? '{}').hidden).toHaveLength(3))
    second.unmount()
    api = null
    render(<Grid columnsPanel={{ storageKey: 'models' }} />)
    expect(visibleIds(await gridOf())).toEqual([])
  })

  it('keeps a separate choice for each grid key', async () => {
    const first = render(<Grid columnsPanel={{ storageKey: 'models' }} />)
    await toggleAllInPanel(await gridOf())
    await waitFor(() => expect(window.localStorage.getItem(KEY)).not.toBeNull())
    first.unmount()
    api = null
    render(<Grid columnsPanel={{ storageKey: 'families' }} />)
    expect(visibleIds(await gridOf())).toEqual(['name', 'output'])
  })
})
