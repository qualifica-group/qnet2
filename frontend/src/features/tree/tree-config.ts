import type { ColDef } from 'ag-grid-community'
import type { TFunction } from 'i18next'
import type { TreeDimension, TreeRecord, TreeTotals } from '@/features/tree/tree-api'

/** How a metric cell is written. */
export type TreeMetricFormat = 'count' | 'euro' | 'percent'

/** One column of the tree (spec 0447, D-3/D-4): the server sums, the ratios are derived here. */
export interface TreeMetric {
  /** Column id, label key `tree.columns.<id>` and sort field. */
  id: string
  format: TreeMetricFormat
  derive: (totals: TreeTotals) => number | null
  /** The server values it reads: the column is left out when one of them is hidden (null). */
  values?: readonly string[]
}

export interface TreeSettings {
  levels: TreeDimension[]
  sortField: string
}

/** What a module brings to the shared "Albero": its levels, columns, presets and popup. */
export interface TreeModule {
  /** API domain: `/<domain>/tree`, the query keys and the record opener. */
  domain: string
  /** `tree.modules.<i18nKey>` holds the module's own texts. */
  i18nKey: string
  dimensions: readonly TreeDimension[]
  presets: readonly (readonly TreeDimension[])[]
  defaultSettings: TreeSettings
  metrics: readonly TreeMetric[]
  /** The popup columns, the open column excluded. */
  recordColumns: (t: TFunction) => ColDef<TreeRecord>[]
  /** How a record is named in the open button's label. */
  recordName: (record: TreeRecord) => string
  /** Name of a node whose key is an enum value the client translates. */
  translateKey?: (t: TFunction, dimension: TreeDimension, key: string) => string | null
}

const CENTS_PER_EURO = 100
const PERCENT = 100

export function centsToEuros(cents: number | null | undefined): number | null {
  return cents === null || cents === undefined ? null : cents / CENTS_PER_EURO
}

/** a / b, or null when either is missing or b is zero (a division by zero stays empty). */
export function ratio(numerator: number | null, denominator: number | null): number | null {
  return numerator === null || denominator === null || denominator === 0 ? null : numerator / denominator
}

export function percentage(numerator: number | null, denominator: number | null): number | null {
  const value = ratio(numerator, denominator)
  return value === null ? null : value * PERCENT
}

/** A server value in cents, as euros. */
export function euros(totals: TreeTotals, value: string): number | null {
  return centsToEuros(totals.values[value])
}

/** The record count and the distinct clients, the two columns every module has. */
export function countMetric(id: string): TreeMetric {
  return { id, format: 'count', derive: (totals) => totals.count }
}

export const CLIENTS_METRIC: TreeMetric = { id: 'clients', format: 'count', derive: (totals) => totals.clients }
