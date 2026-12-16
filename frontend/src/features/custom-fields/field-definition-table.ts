import type { ResponsibleIdKey } from '@/features/company-sites/types'
import type {
  CustomFieldConfig,
  CustomFieldOption,
  TableColumnType,
  TableFieldColumn,
  TableFieldConfig,
  TableFieldNotify,
  TableSummaryStrategy,
} from '@/features/custom-fields/types'

/**
 * Admin-form model of a `table` field definition (spec 0180 `TableFieldConfig`):
 * the flat RHF bag the columns editor edits, plus the hydration from a persisted
 * `config` and the projection back onto the wire shape.
 */

/** Backend `custom-fields.table.max_columns`. */
export const TABLE_MAX_COLUMNS = 20
/** Backend `custom-fields.table.max_rows`. */
export const TABLE_MAX_ROWS = 200
/** Backend column/selectable `key` shape. */
export const TABLE_KEY_PATTERN = /^[a-z][a-z0-9_]{0,63}$/
/** Column key the server reserves for the row identifier. */
export const TABLE_RESERVED_KEY = 'id'

/** Column types a `table` accepts (D-2: simple types only). */
export const TABLE_COLUMN_TYPES: readonly TableColumnType[] = [
  'text',
  'textarea',
  'integer',
  'decimal',
  'boolean',
  'enum',
  'date',
  'datetime',
  'time',
  'email',
  'url',
  'color',
]

/** Summary column types a grid label may name (backend `TableFieldSchema::GRID_LABEL_COLUMN_TYPES`). */
export const TABLE_GRID_LABEL_COLUMN_TYPES: readonly TableColumnType[] = ['date', 'datetime']

/** Backend `TableFieldConfigValidator::MAX_LENGTH`. */
export const TABLE_GRID_LABEL_MAX_LENGTH = 191

/** Column types the grid summary can be computed from. */
export const TABLE_SUMMARY_COLUMN_TYPES: readonly TableColumnType[] = [
  'date',
  'datetime',
  'time',
  'integer',
  'decimal',
  'text',
  'enum',
]

export interface TableColumnOptionRow {
  value: string
  label: string
  /** Not editable here; carried through so an edit never drops a persisted colour. */
  color: string
}

export interface TableColumnRow {
  key: string
  label: string
  type: TableColumnType
  required: boolean
  /** True once the admin edited `key` by hand (or it was persisted): stops deriving it from the label. */
  key_touched: boolean
  /** Per-type column config, carried through untouched. */
  config: Record<string, unknown> | null
  options: TableColumnOptionRow[]
}

export interface TableDefinitionBag {
  columns: TableColumnRow[]
  selectable_enabled: boolean
  selectable_key: string
  selectable_label: string
  /** `''` = no summary. */
  summary_column: string
  summary_strategy: '' | TableSummaryStrategy
  /** `''` = the grid column keeps the table cell; otherwise it shows the summary date alone under this label. */
  summary_grid_label: string
  min_rows: number | null
  max_rows: number | null
  /** Row event (spec 0390); the `notify_*` fields below are meaningful only when enabled. */
  notify_enabled: boolean
  /** `''` = every added row; otherwise a boolean column key or the selectable key. */
  notify_trigger: string
  notify_email_template_id: number | null
  notify_record_team: boolean
  notify_user_ids: number[]
  notify_role_ids: number[]
  notify_emails: string[]
  notify_site_responsibles: ResponsibleIdKey[]
}

/** Backend `TableRowNotifyConfigValidator::MAX_IDS`. */
export const TABLE_NOTIFY_MAX_IDS = 50
/** Backend `TableRowNotifyConfigValidator::MAX_EMAILS`. */
export const TABLE_NOTIFY_MAX_EMAILS = 20

export function blankTableColumn(): TableColumnRow {
  return { key: '', label: '', type: 'text', required: false, key_touched: false, config: null, options: [] }
}

export function blankTableColumnOption(): TableColumnOptionRow {
  return { value: '', label: '', color: '' }
}

export function emptyTableDefinition(): TableDefinitionBag {
  return {
    columns: [],
    selectable_enabled: false,
    selectable_key: '',
    selectable_label: '',
    summary_column: '',
    summary_strategy: '',
    summary_grid_label: '',
    min_rows: null,
    max_rows: null,
    ...hydrateTableNotify(null),
  }
}

type TableNotifyBag = Pick<
  TableDefinitionBag,
  | 'notify_enabled'
  | 'notify_trigger'
  | 'notify_email_template_id'
  | 'notify_record_team'
  | 'notify_user_ids'
  | 'notify_role_ids'
  | 'notify_emails'
  | 'notify_site_responsibles'
>

/** A disabled notification still defaults to "the record's team", the common case once switched on. */
function hydrateTableNotify(notify: TableFieldNotify | null | undefined): TableNotifyBag {
  return {
    notify_enabled: Boolean(notify),
    notify_trigger: notify?.trigger ?? '',
    notify_email_template_id: notify?.email_template_id ?? null,
    notify_record_team: notify ? notify.record_team : true,
    notify_user_ids: notify?.user_ids ?? [],
    notify_role_ids: notify?.role_ids ?? [],
    notify_emails: notify?.emails ?? [],
    notify_site_responsibles: notify?.site_responsibles ?? [],
  }
}

function buildTableNotify(bag: TableDefinitionBag): TableFieldNotify | null {
  if (!bag.notify_enabled) {
    return null
  }
  return {
    trigger: bag.notify_trigger === '' ? null : bag.notify_trigger,
    email_template_id: bag.notify_email_template_id,
    record_team: bag.notify_record_team,
    user_ids: bag.notify_user_ids,
    role_ids: bag.notify_role_ids,
    emails: bag.notify_emails,
    site_responsibles: bag.notify_site_responsibles,
  }
}

/** Snake_case key suggested from a column label (`Data verifica` -> `data_verifica`). */
export function suggestColumnKey(label: string): string {
  return label
    .normalize('NFD')
    .replace(/[̀-ͯ]/g, '')
    .toLowerCase()
    .replace(/[^a-z0-9]+/g, '_')
    .replace(/^_+|_+$/g, '')
    .replace(/^[0-9_]+/, '')
    .slice(0, 64)
}

/** Hydrates the bag from a persisted definition `config` (edit/duplicate mode). */
export function hydrateTableDefinition(config: CustomFieldConfig | null): TableDefinitionBag {
  if (!config?.columns) {
    return emptyTableDefinition()
  }
  return {
    columns: config.columns.map((column) => ({
      key: column.key,
      label: column.label,
      type: column.type,
      required: Boolean(column.required),
      key_touched: true,
      config: (column.config as Record<string, unknown> | null | undefined) ?? null,
      options: (column.options ?? []).map((option) => ({
        value: option.value,
        label: option.label,
        color: option.color ?? '',
      })),
    })),
    selectable_enabled: Boolean(config.selectable),
    selectable_key: config.selectable?.key ?? '',
    selectable_label: config.selectable?.label ?? '',
    summary_column: config.summary?.column ?? '',
    summary_strategy: config.summary?.strategy ?? '',
    summary_grid_label: config.summary?.grid_label ?? '',
    min_rows: config.min_rows ?? null,
    max_rows: config.max_rows ?? null,
    ...hydrateTableNotify(config.notify),
  }
}

function toWireColumn(column: TableColumnRow): TableFieldColumn {
  const wire: TableFieldColumn = {
    key: column.key,
    label: column.label,
    type: column.type,
    required: column.required,
  }
  if (column.config && Object.keys(column.config).length > 0) {
    wire.config = column.config as CustomFieldConfig
  }
  if (column.type === 'enum') {
    wire.options = column.options.map<CustomFieldOption>((option) => ({
      value: option.value,
      label: option.label,
      ...(option.color ? { color: option.color } : {}),
    }))
  }
  return wire
}

/** Whether `key` is a date column, the only summary a grid label may name. */
export function isGridLabelColumn(bag: Pick<TableDefinitionBag, 'columns'>, key: string): boolean {
  const type = bag.columns.find((column) => column.key === key)?.type
  return type !== undefined && TABLE_GRID_LABEL_COLUMN_TYPES.includes(type)
}

/** Projects the bag onto `TableFieldConfig`; `strategy: selected` without a selectable is dropped (the schema blocks it before submit). */
export function buildTableConfig(bag: TableDefinitionBag): TableFieldConfig {
  const config: TableFieldConfig = { columns: bag.columns.map(toWireColumn) }
  if (bag.selectable_enabled) {
    config.selectable = { key: bag.selectable_key, label: bag.selectable_label }
  }
  if (bag.summary_column && bag.summary_strategy) {
    config.summary = { column: bag.summary_column, strategy: bag.summary_strategy }
    const gridLabel = bag.summary_grid_label.trim()
    if (gridLabel && isGridLabelColumn(bag, bag.summary_column)) {
      config.summary.grid_label = gridLabel
    }
  }
  if (bag.min_rows !== null) {
    config.min_rows = bag.min_rows
  }
  if (bag.max_rows !== null) {
    config.max_rows = bag.max_rows
  }
  const notify = buildTableNotify(bag)
  if (notify) {
    config.notify = notify
  }
  return config
}
