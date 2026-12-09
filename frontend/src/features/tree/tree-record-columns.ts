import type { ColDef, ValueFormatterParams } from 'ag-grid-community'
import type { TFunction } from 'i18next'
import { formatEuro } from '@/features/invoices/invoice-format'
import { formatDate } from '@/lib/formatting/date-display'
import type { TreeRecord } from '@/features/tree/tree-api'
import { centsToEuros } from '@/features/tree/tree-config'
import { TreeRecordOpenCell } from '@/features/tree/tree-record-open-cell'

const OPEN_COLUMN_WIDTH = 52
const TEXT_MIN_WIDTH = 120
const NUMBER_MIN_WIDTH = 110

function formatAmount({ value }: ValueFormatterParams<TreeRecord, number | null>): string {
  return value === null || value === undefined ? '' : formatEuro(value)
}

/** The first popup column: the eye that opens the record. */
export const TREE_RECORD_OPEN_COLUMN: ColDef<TreeRecord> = {
  colId: 'open',
  headerName: '',
  width: OPEN_COLUMN_WIDTH,
  minWidth: OPEN_COLUMN_WIDTH,
  maxWidth: OPEN_COLUMN_WIDTH,
  sortable: false,
  resizable: false,
  cellRenderer: TreeRecordOpenCell,
}

/** A text field of the record, label `tree.records.columns.<label>`. */
export function recordTextColumn(t: TFunction, field: string, label: string, flex = 1): ColDef<TreeRecord> {
  return { field, headerName: t(`tree.records.columns.${label}`), flex, minWidth: TEXT_MIN_WIDTH, tooltipField: field }
}

/** A date field of the record. */
export function recordDateColumn(t: TFunction, field: string, label: string): ColDef<TreeRecord> {
  return {
    field,
    headerName: t(`tree.records.columns.${label}`),
    flex: 1,
    minWidth: TEXT_MIN_WIDTH,
    valueFormatter: ({ value }) => (typeof value === 'string' && value !== '' ? formatDate(value) : ''),
  }
}

/** An amount in cents of the record, label `tree.columns.<label>`; left out when the server hides it. */
export function recordAmountColumn(t: TFunction, field: string, label: string): ColDef<TreeRecord> {
  return {
    colId: field,
    headerName: t(`tree.columns.${label}`),
    valueGetter: ({ data }) => centsToEuros(data?.[field] as number | null | undefined),
    type: 'rightAligned',
    minWidth: NUMBER_MIN_WIDTH,
    flex: 1,
    valueFormatter: formatAmount,
  }
}

/** A plain number of the record (a percentage or a count), label `tree.records.columns.<label>`. */
export function recordNumberColumn(t: TFunction, field: string, label: string): ColDef<TreeRecord> {
  return { field, headerName: t(`tree.records.columns.${label}`), type: 'rightAligned', minWidth: NUMBER_MIN_WIDTH, flex: 1 }
}

/** The amount columns whose server value is present on the first record (a hidden one is null on every record). */
export function visibleRecordAmounts(records: readonly TreeRecord[], columns: ColDef<TreeRecord>[]): ColDef<TreeRecord>[] {
  const first = records[0]
  return columns.filter((column) => column.colId === undefined || first === undefined || first[column.colId] !== null)
}
