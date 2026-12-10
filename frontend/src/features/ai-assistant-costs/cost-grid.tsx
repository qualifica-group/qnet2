import { useTranslation } from 'react-i18next'
import { useMemo } from 'react'
import type { ColDef } from 'ag-grid-community'
import { ClientGrid } from '@/components/data-table/client-grid'
import { formatCount, formatUsd } from '@/features/ai-assistant-costs/format'

/** One line of a cost table; tokens are absent for the breakdowns that do not carry them. */
export interface CostGridRow {
  key: string
  name: string
  requests: number
  inputTokens?: number
  outputTokens?: number
  cost: string
}

interface CostGridProps {
  title: string
  nameHeader: string
  rows: CostGridRow[]
  note?: string
}

const NUMBER_COLUMN: ColDef<CostGridRow> = { type: 'rightAligned', filter: 'agNumberColumnFilter' }

/** Costs are decimal strings: sort and filter on the number, show the string untouched. */
function costColumn(header: string): ColDef<CostGridRow> {
  return {
    field: 'cost',
    headerName: header,
    type: 'rightAligned',
    filter: 'agNumberColumnFilter',
    filterValueGetter: ({ data }) => Number(data?.cost),
    comparator: (a: string, b: string) => Number(a) - Number(b),
    valueFormatter: ({ value }) => formatUsd(String(value)),
    initialSort: 'desc',
    minWidth: 110,
  }
}

/** Client-side AG Grid with the app theme: sorted by cost, sized to its rows, figures only. */
export function CostGrid({ title, nameHeader, rows, note }: CostGridProps) {
  const { t } = useTranslation('aiAssistantCosts')
  const hasTokens = rows.some((row) => row.inputTokens !== undefined)

  const columnDefs = useMemo<ColDef<CostGridRow>[]>(
    () => [
      { field: 'name', headerName: nameHeader, flex: 2, minWidth: 140, tooltipField: 'name', filter: 'agTextColumnFilter' },
      { ...NUMBER_COLUMN, field: 'requests', headerName: t('tables.requests'), valueFormatter: ({ value }) => formatCount(value), minWidth: 100 },
      ...(hasTokens
        ? ([
            { ...NUMBER_COLUMN, field: 'inputTokens', headerName: t('tables.inputTokens'), valueFormatter: ({ value }) => formatCount(value ?? 0), minWidth: 120 },
            { ...NUMBER_COLUMN, field: 'outputTokens', headerName: t('tables.outputTokens'), valueFormatter: ({ value }) => formatCount(value ?? 0), minWidth: 120 },
          ] satisfies ColDef<CostGridRow>[])
        : []),
      costColumn(t('tables.cost')),
    ],
    [hasTokens, nameHeader, t],
  )

  return (
    <section aria-label={title} className="flex min-w-0 flex-col gap-2">
      <h3 className="text-xs font-medium text-muted-foreground">{title}</h3>
      {rows.length === 0 ? (
        <p className="rounded-xl border border-border bg-card px-3 py-4 text-xs text-muted-foreground">{t('tables.empty')}</p>
      ) : (
        <ClientGrid<CostGridRow> columnDefs={columnDefs} getRowId={(row) => row.key} rowData={rows} />
      )}
      {note ? <p className="text-xs text-muted-foreground">{note}</p> : null}
    </section>
  )
}
