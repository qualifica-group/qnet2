import { QUOTES_DOMAIN } from '@/features/quotes/api'
import { CLIENTS_METRIC, countMetric, euros, percentage, ratio, type TreeModule } from '@/features/tree/tree-config'
import { recordAmountColumn, recordDateColumn, recordTextColumn } from '@/features/tree/tree-record-columns'

const COSTS = ['cost_cents', 'margin_cents'] as const

/**
 * The Offerte "Albero" (spec 0447, D-4): categories and business function from
 * the revenue lines, Stato the system status; cost and margin only with
 * `quotes.viewCosts` (the server sends them null otherwise).
 */
export const QUOTE_TREE_MODULE: TreeModule = {
  domain: QUOTES_DOMAIN,
  i18nKey: 'quotes',
  dimensions: [
    'business_function',
    'parent_category',
    'sub_category',
    'status',
    'workflow_status',
    'company',
    'company_site',
    'operational_site',
    'supervisor',
    'commercial',
    'commercial_partner',
    'reporter',
    'registry',
  ],
  presets: [
    ['business_function', 'status'],
    ['status', 'workflow_status'],
    ['company', 'business_function'],
    ['supervisor', 'status'],
    ['commercial', 'status'],
    ['parent_category', 'sub_category'],
    ['business_function', 'supervisor', 'registry'],
  ],
  defaultSettings: { levels: ['business_function', 'status', 'registry'], sortField: 'revenue' },
  metrics: [
    countMetric('quotes'),
    { id: 'revenue', format: 'euro', derive: (totals) => euros(totals, 'revenue_cents') },
    { id: 'cost', format: 'euro', derive: (totals) => euros(totals, 'cost_cents'), values: COSTS },
    { id: 'margin', format: 'euro', derive: (totals) => euros(totals, 'margin_cents'), values: COSTS },
    {
      id: 'marginPct',
      format: 'percent',
      derive: (totals) => percentage(euros(totals, 'margin_cents'), euros(totals, 'revenue_cents')),
      values: COSTS,
    },
    { id: 'accepted', format: 'count', derive: (totals) => totals.values.accepted ?? null },
    { id: 'acceptedPct', format: 'percent', derive: (totals) => percentage(totals.values.accepted ?? null, totals.count) },
    CLIENTS_METRIC,
    { id: 'ticket', format: 'euro', derive: (totals) => ratio(euros(totals, 'revenue_cents'), totals.count) },
  ],
  recordColumns: (t) => [
    recordTextColumn(t, 'code', 'quoteCode'),
    recordTextColumn(t, 'title', 'title', 3),
    recordTextColumn(t, 'client', 'client', 2),
    recordDateColumn(t, 'quote_date', 'quoteDate'),
    recordTextColumn(t, 'status', 'status'),
    recordTextColumn(t, 'workflow_status', 'workflowStatus', 2),
    recordAmountColumn(t, 'revenue_cents', 'revenue'),
    recordAmountColumn(t, 'cost_cents', 'cost'),
    recordAmountColumn(t, 'margin_cents', 'margin'),
    recordDateColumn(t, 'accepted_at', 'acceptedAt'),
  ],
  recordName: (record) => String(record.code ?? record.id),
}
