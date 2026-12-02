import { OPPORTUNITIES_DOMAIN } from '@/features/opportunities/api'
import { CLIENTS_METRIC, countMetric, euros, percentage, ratio, type TreeModule } from '@/features/tree/tree-config'
import { recordAmountColumn, recordNumberColumn, recordTextColumn } from '@/features/tree/tree-record-columns'

/**
 * The Opportunita' "Albero" (spec 0447, D-3): Stato is the system status of the
 * offers, values are the estimated and the weighted (value x probability) value.
 */
export const OPPORTUNITY_TREE_MODULE: TreeModule = {
  domain: OPPORTUNITIES_DOMAIN,
  i18nKey: 'opportunities',
  dimensions: [
    'business_function',
    'parent_category',
    'sub_category',
    'status',
    'operational_site',
    'supervisor',
    'commercial',
    'commercial_partner',
    'reporter',
    'registry',
  ],
  presets: [
    ['business_function', 'status'],
    ['status', 'registry'],
    ['supervisor', 'status'],
    ['commercial', 'status'],
    ['parent_category', 'sub_category'],
    ['business_function', 'supervisor', 'registry'],
  ],
  defaultSettings: { levels: ['business_function', 'status', 'registry'], sortField: 'estimated' },
  metrics: [
    countMetric('opportunities'),
    { id: 'estimated', format: 'euro', derive: (totals) => euros(totals, 'estimated_cents') },
    { id: 'weighted', format: 'euro', derive: (totals) => euros(totals, 'weighted_cents') },
    {
      id: 'probabilityPct',
      format: 'percent',
      derive: (totals) => percentage(euros(totals, 'weighted_cents'), euros(totals, 'estimated_cents')),
    },
    { id: 'quotes', format: 'count', derive: (totals) => totals.values.quotes ?? null },
    CLIENTS_METRIC,
    { id: 'ticket', format: 'euro', derive: (totals) => ratio(euros(totals, 'estimated_cents'), totals.count) },
  ],
  recordColumns: (t) => [
    recordTextColumn(t, 'name', 'name', 3),
    recordTextColumn(t, 'client', 'client', 2),
    recordTextColumn(t, 'status', 'status', 2),
    recordNumberColumn(t, 'success_probability', 'probability'),
    recordAmountColumn(t, 'estimated_cents', 'estimated'),
    recordAmountColumn(t, 'weighted_cents', 'weighted'),
    recordNumberColumn(t, 'quotes', 'quotes'),
  ],
  recordName: (record) => String(record.name ?? record.id),
}
