import type { ISetFilterParams, SetFilterValuesFuncParams, ValueFormatterParams } from 'ag-grid-community'
import { beforeEach, describe, expect, it, vi } from 'vitest'
import { buildColumnFilter } from '@/components/data-table/column-filters'
import { createRelationFilterLabels, relationFilterResource } from '@/components/data-table/relation-filter-labels'
import { fetchForSelect } from '@/features/for-select/api'
import { fetchTableColumnValues } from '@/features/table/api'
import type { TableColumn } from '@/features/table/types'

vi.mock('@/features/table/api', () => ({ fetchTableColumnValues: vi.fn() }))
vi.mock('@/features/for-select/api', () => ({ fetchForSelect: vi.fn() }))

const fetchValuesMock = vi.mocked(fetchTableColumnValues)
const fetchForSelectMock = vi.mocked(fetchForSelect)

function relationColumn(partial: Partial<TableColumn> = {}): TableColumn {
  return {
    id: 'attr.user_registry',
    label: 'Anagrafica Utente',
    type: 'text',
    filterType: 'set',
    visible: true,
    width: null,
    order: 0,
    sortable: true,
    filterable: true,
    source: 'attribute',
    editor: 'relation',
    relation: { resource: 'registries' },
    ...partial,
  }
}

function forSelectPage(items: { id: number; label: string }[]) {
  return { items, pagination: { offset: 0, limit: 1, total: null } } as Awaited<ReturnType<typeof fetchForSelect>>
}

const format = (params: ISetFilterParams, value: unknown): string | null | undefined =>
  params.valueFormatter?.({ value } as ValueFormatterParams)

beforeEach(() => {
  fetchValuesMock.mockReset()
  fetchForSelectMock.mockReset()
})

describe('relationFilterResource', () => {
  it('returns the resource of a dynamic single or multi relation column', () => {
    expect(relationFilterResource(relationColumn())).toBe('registries')
    expect(relationFilterResource(relationColumn({ source: 'custom', editor: 'multiselect' }))).toBe('registries')
  })

  it('returns undefined for a native column or a dynamic column that is not a relation', () => {
    expect(relationFilterResource(relationColumn({ source: undefined }))).toBeUndefined()
    expect(relationFilterResource(relationColumn({ editor: 'select' }))).toBeUndefined()
    expect(relationFilterResource(relationColumn({ relation: undefined }))).toBeUndefined()
  })
})

describe('createRelationFilterLabels', () => {
  it('resolves ids to names, keeps the blank entry empty and sorts by name', async () => {
    fetchForSelectMock.mockResolvedValue(forSelectPage([{ id: 7, label: 'Rossi Mario' }, { id: 3, label: 'Bianchi Anna' }]))
    const labels = createRelationFilterLabels('registries')

    await labels.load([null, '7', 3])

    expect(fetchForSelectMock).toHaveBeenCalledWith('registries', { offset: 0, limit: 1, ids: [7, 3], includeTotal: false })
    expect(labels.format('7')).toBe('Rossi Mario')
    expect(labels.format(3)).toBe('Bianchi Anna')
    expect(labels.format(null)).toBe('')
    expect(['7', '3'].sort(labels.compare)).toEqual(['3', '7'])
  })

  it('fetches only the ids not resolved yet, in batches', async () => {
    fetchForSelectMock.mockResolvedValue(forSelectPage([]))
    const labels = createRelationFilterLabels('registries')
    const ids = Array.from({ length: 150 }, (_, index) => index + 1)

    await labels.load(ids)

    expect(fetchForSelectMock).toHaveBeenCalledTimes(2)
    expect(fetchForSelectMock.mock.calls[1][1]?.ids).toHaveLength(50)

    fetchForSelectMock.mockClear()
    fetchForSelectMock.mockResolvedValue(forSelectPage([{ id: 1, label: 'Uno' }]))
    await labels.load([1])
    await labels.load([1])

    expect(fetchForSelectMock).toHaveBeenCalledTimes(1)
  })

  it('falls back to the raw id when the labels cannot be fetched', async () => {
    fetchForSelectMock.mockRejectedValue(new Error('network error'))
    const labels = createRelationFilterLabels('registries')

    await expect(labels.load(['9'])).resolves.toBeUndefined()
    expect(labels.format('9')).toBe('9')
  })
})

describe('buildColumnFilter on a relation column', () => {
  it('hands the checklist its ids only once their names are resolved', async () => {
    fetchValuesMock.mockResolvedValue({ values: [null, '21210'], hasMore: false })
    fetchForSelectMock.mockResolvedValue(forSelectPage([{ id: 21210, label: 'Verdi Luca' }]))
    const { filter, filterParams } = buildColumnFilter('request-management', relationColumn(), (key) => key, 12)
    const params = filterParams as ISetFilterParams
    const success = vi.fn()

    expect(filter).toBe('agSetColumnFilter')
    if (typeof params.values !== 'function') {
      throw new Error('expected an async values callback')
    }
    params.values({
      api: { getFilterModel: () => ({}), getGridOption: () => undefined },
      success,
    } as unknown as SetFilterValuesFuncParams)
    await vi.waitFor(() => expect(success).toHaveBeenCalledWith([null, '21210']))

    expect(format(params, '21210')).toBe('Verdi Luca')
    expect(params.comparator).toBeTypeOf('function')
  })
})
