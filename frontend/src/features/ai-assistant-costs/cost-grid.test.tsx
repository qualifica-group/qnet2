import { describe, expect, it, vi } from 'vitest'
import { render } from '@testing-library/react'
import type { ColDef } from 'ag-grid-community'
import { CostGrid, type CostGridRow } from '@/features/ai-assistant-costs/cost-grid'

let capturedColumns: ColDef<CostGridRow>[] = []

vi.mock('@/components/data-table/client-grid', () => ({
  ClientGrid: ({ columnDefs }: { columnDefs: ColDef<CostGridRow>[] }) => {
    capturedColumns = columnDefs
    return null
  },
}))

describe('CostGrid', () => {
  it('lets the name column be filtered as text, like the figures are filtered as numbers', () => {
    render(<CostGrid title="By model" nameHeader="Model" rows={[{ key: 'a', name: 'acme', requests: 1, cost: '1.000000000000' }]} />)

    expect(capturedColumns.find((column) => column.field === 'name')?.filter).toBe('agTextColumnFilter')
  })
})
