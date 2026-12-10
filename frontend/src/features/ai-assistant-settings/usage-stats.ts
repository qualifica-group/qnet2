import type { ColDef } from 'ag-grid-community'
import type { TFunction } from 'i18next'

/** Usage figures of OpenRouter, keyed by model id (backend `OpenRouterUsageSnapshot`). */
export interface UsageStats {
  trend_rank: Record<string, number>
  tool_usage_7d: Record<string, number>
  as_of: string | null
  unavailable_reason: 'no_key' | 'unavailable' | null
}

/** A model row as the usage columns read it; the catalog fills the two fields from `UsageStats`. */
export interface UsageRow {
  trend_rank: number | null
  tool_usage_7d: number | null
}

const NO_VALUE = '—'

export function formatToolUsage(tokens: number | null, language: string): string {
  if (tokens === null) return NO_VALUE
  return new Intl.NumberFormat(language, { notation: 'compact', maximumFractionDigits: 1 }).format(tokens)
}

/** Unknown values stay last whichever the direction: AG Grid inverts the result when descending. */
function compareNullable(a: number | null, b: number | null, isDescending: boolean, order: 1 | -1): number {
  if (a === null || b === null) {
    if (a === b) return 0
    return (a === null ? 1 : -1) * (isDescending ? -1 : 1)
  }
  return (a - b) * order
}

/** Position 1 is the most used: ascending order. */
export function compareTrend(a: number | null, b: number | null, isDescending = false): number {
  return compareNullable(a, b, isDescending, 1)
}

/** More tokens first. */
export function compareToolUsage(a: number | null, b: number | null, isDescending = false): number {
  return compareNullable(a, b, isDescending, -1)
}

export function usageUnavailableKey(reason: UsageStats['unavailable_reason']): string | null {
  if (reason === 'no_key') return 'unavailable.noKey'
  return reason === null ? null : 'unavailable.notResponding'
}

/** The two columns and their sort, ready to append to the model grid (phase B). `t` is bound to `aiAssistantUsage`. */
export function buildUsageColumns<TRow extends UsageRow>(t: TFunction, language: string): ColDef<TRow>[] {
  return [
    {
      colId: 'trend_rank',
      headerName: t('columns.trend'),
      valueGetter: ({ data }) => data?.trend_rank ?? null,
      valueFormatter: ({ value }) => (value === null || value === undefined ? NO_VALUE : `#${value}`),
      comparator: (a, b, _na, _nb, isDescending) => compareTrend(a ?? null, b ?? null, isDescending),
    },
    {
      colId: 'tool_usage_7d',
      headerName: t('columns.toolUsage'),
      valueGetter: ({ data }) => data?.tool_usage_7d ?? null,
      valueFormatter: ({ value }) => formatToolUsage(value ?? null, language),
      comparator: (a, b, _na, _nb, isDescending) => compareToolUsage(a ?? null, b ?? null, isDescending),
    },
  ]
}
