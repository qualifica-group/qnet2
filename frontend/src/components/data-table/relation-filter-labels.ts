/**
 * Labels for the Set Filter checklist of a dynamic relation column (`attr.*`
 * or `custom.*` pointing at another entity, e.g. "Anagrafica Utente"): the
 * backend lists the bare stored ids, the same ids the filter sends back, so
 * the names are resolved here through the column's `/for-select` resource,
 * like `RelationIdCell` does for the cell.
 */
import { fetchForSelect } from '@/features/for-select/api'
import type { TableColumn } from '@/features/table/types'

/** Ids per `/for-select` call: keeps the repeated `ids[]=` query string short. */
const IDS_PER_REQUEST = 100

const RELATION_EDITORS = new Set(['relation', 'multiselect'])

export interface RelationFilterLabels {
  /** Fetches the labels of the ids not resolved yet; a failure leaves them unresolved. */
  load: (values: readonly unknown[]) => Promise<void>
  /** The resolved name, the raw id while unresolved, '' for the blank entry. */
  format: (value: unknown) => string
  /** Orders the checklist by name instead of by id. */
  compare: (left: unknown, right: unknown) => number
}

/** The `/for-select` resource of a dynamic relation column, else undefined. */
export function relationFilterResource(column: TableColumn): string | undefined {
  const isDynamic = column.source === 'custom' || column.source === 'attribute'

  return isDynamic && RELATION_EDITORS.has(column.editor ?? '') ? column.relation?.resource || undefined : undefined
}

function toId(value: unknown): number | null {
  if (typeof value === 'number' && Number.isInteger(value)) {
    return value
  }

  return typeof value === 'string' && /^\d+$/.test(value) ? Number(value) : null
}

function chunk(ids: number[]): number[][] {
  const chunks: number[][] = []
  for (let start = 0; start < ids.length; start += IDS_PER_REQUEST) {
    chunks.push(ids.slice(start, start + IDS_PER_REQUEST))
  }

  return chunks
}

export function createRelationFilterLabels(resource: string): RelationFilterLabels {
  const labels = new Map<number, string>()

  const format = (value: unknown): string => {
    if (value === null || value === undefined || value === '') {
      return ''
    }
    const id = toId(value)

    return (id !== null ? labels.get(id) : undefined) ?? String(value)
  }

  const load = async (values: readonly unknown[]): Promise<void> => {
    const missing = [...new Set(values.map(toId))].filter((id): id is number => id !== null && !labels.has(id))

    await Promise.all(
      chunk(missing).map(async (ids) => {
        const response = await fetchForSelect(resource, { offset: 0, limit: 1, ids, includeTotal: false })
        for (const item of response.items) {
          labels.set(item.id, item.label)
        }
      }),
    ).catch(() => undefined)
  }

  const compare = (left: unknown, right: unknown): number =>
    format(left).localeCompare(format(right), undefined, { sensitivity: 'base', numeric: true })

  return { load, format, compare }
}
