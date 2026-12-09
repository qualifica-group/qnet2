import { WORK_ORDERS_DOMAIN } from '@/features/work-orders/api'
import { PROJECT_WORK_ORDERS_DOMAIN } from '@/features/work-orders/project-work-order-module'
import type { TreeTotals } from '@/features/tree/tree-api'
import {
  CLIENTS_METRIC,
  countMetric,
  euros,
  percentage,
  ratio,
  type TreeModule,
} from '@/features/tree/tree-config'
import { recordAmountColumn, recordTextColumn } from '@/features/tree/tree-record-columns'

const AMOUNTS = ['revenue_cents', 'mol_cents', 'collected_cents'] as const

const revenue = (totals: TreeTotals) => euros(totals, 'revenue_cents')
const collected = (totals: TreeTotals) => euros(totals, 'collected_cents')

/** The Commesse "Albero" (spec 0445): its levels, columns (D-7, amounts only when visible, D-11) and popup. */
export const WORK_ORDER_TREE_MODULE: TreeModule = {
  domain: WORK_ORDERS_DOMAIN,
  i18nKey: 'workOrders',
  dimensions: [
    'business_function',
    'parent_category',
    'sub_category',
    'company',
    'company_site',
    'operational_site',
    'work_phase',
    'workflow_status',
    'supervisor',
    'commercial',
    'commercial_partner',
    'reporter',
    'registry',
  ],
  presets: [
    ['business_function', 'supervisor'],
    ['business_function', 'registry'],
    ['company', 'business_function'],
    ['supervisor', 'registry'],
    ['work_phase', 'workflow_status'],
    ['registry', 'work_phase'],
    ['business_function', 'supervisor', 'registry'],
  ],
  defaultSettings: { levels: ['business_function', 'supervisor', 'registry'], sortField: 'revenue' },
  metrics: [
    countMetric('workOrders'),
    { id: 'revenue', format: 'euro', derive: revenue, values: AMOUNTS },
    { id: 'mol', format: 'euro', derive: (totals) => euros(totals, 'mol_cents'), values: AMOUNTS },
    { id: 'marginPct', format: 'percent', derive: (totals) => percentage(euros(totals, 'mol_cents'), revenue(totals)), values: AMOUNTS },
    { id: 'collected', format: 'euro', derive: collected, values: AMOUNTS },
    { id: 'collectedPct', format: 'percent', derive: (totals) => percentage(collected(totals), revenue(totals)), values: AMOUNTS },
    {
      id: 'toCollect',
      format: 'euro',
      derive: (totals) => {
        const value = revenue(totals)
        const done = collected(totals)
        return value === null || done === null ? null : value - done
      },
      values: AMOUNTS,
    },
    CLIENTS_METRIC,
    { id: 'ticket', format: 'euro', derive: (totals) => ratio(revenue(totals), totals.count), values: AMOUNTS },
  ],
  recordColumns: (t) => [
    recordTextColumn(t, 'code', 'workOrderCode'),
    recordTextColumn(t, 'title', 'title', 3),
    recordTextColumn(t, 'client', 'client', 2),
    {
      field: 'work_phase',
      headerName: t('tree.records.columns.workPhase'),
      flex: 1,
      minWidth: 120,
      valueFormatter: ({ value }) => (typeof value === 'string' && value !== '' ? t(`enums.work_order_work_phase.${value}`, { defaultValue: value }) : ''),
    },
    recordTextColumn(t, 'workflow_status', 'workflowStatus', 2),
    recordAmountColumn(t, 'revenue_cents', 'revenue'),
    recordAmountColumn(t, 'mol_cents', 'mol'),
    recordAmountColumn(t, 'collected_cents', 'collected'),
  ],
  recordName: (record) => String(record.code ?? record.id),
  translateKey: (t, dimension, key) => (dimension === 'work_phase' ? t(`enums.work_order_work_phase.${key}`) : null),
}

/** The same "Albero" on Commesse di Progetto (user request 2026-12-09): `/project-work-orders/tree`, records opening in that module. */
export const PROJECT_WORK_ORDER_TREE_MODULE: TreeModule = { ...WORK_ORDER_TREE_MODULE, domain: PROJECT_WORK_ORDERS_DOMAIN }
