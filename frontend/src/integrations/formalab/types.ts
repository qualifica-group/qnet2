/** Mirrors the frozen data_contract of spec 0422. */

export type FormalabSyncTrigger = 'schedule' | 'manual' | 'webhook' | 'work_order'
export type FormalabSyncOutcome = 'running' | 'success' | 'failure'

export interface FormalabSyncRun {
  id: number
  trigger: FormalabSyncTrigger
  outcome: FormalabSyncOutcome
  started_at: string
  finished_at: string | null
  classes_synced: number
  work_orders_updated: number
  /** Classes removed because Formalab no longer has them (spec 0426 D-12). */
  classes_removed: number
  error_message: string | null
  /** Set on a run that succeeded with a caveat, e.g. course fields whose attribute code no longer exists. */
  warning_message: string | null
}

/** `GET /sync-state`: the cheap part of the status, polled while a sync runs. */
export interface FormalabSyncState {
  /** A catalogue sync is queued or running: another one is refused (409) until it ends. */
  sync_in_progress: boolean
  last_sync: FormalabSyncRun | null
}

export interface FormalabStatus {
  base_url: string | null
  credentials_configured: boolean
  inbound_enabled: boolean
  /** The automatic catalogue sync is on (production only): elsewhere it runs on demand only. */
  scheduled_sync: boolean
  sync_interval_minutes: number
  /** A catalogue sync is queued or running: another one is refused (409) until it ends. */
  sync_in_progress: boolean
  last_sync: FormalabSyncRun | null
  classes_count: number
  linked_work_orders_count: number
  /** Why the work orders of the linked categories are still unlinked (spec 0426 D-7): `linkable` wait for the next sync. */
  unlinked_work_orders: { linkable: number; unmatched: number; without_course_name: number }
  /** Course field codes (flexible attributes) that no attribute carries any more: they stop updating. */
  missing_course_fields: string[]
  calls_last_24h: { total: number; failures: number; inbound: number; outbound: number }
}

export interface FormalabConnectionTest {
  ok: boolean
  latency_ms: number | null
  message: string | null
}

export interface FormalabClass {
  edition_id: number
  label: string
  code: string
  title: string
  status: string | null
  course_status: string | null
  start_date: string | null
  end_date: string | null
  total_hours: number | null
  exam_date: string | null
  site_name: string | null
  site_city: string | null
  learners_count: number | null
  last_seen_at: string | null
}

export interface FormalabLink {
  edition_id: number
  linked_at: string
  linked_by: { id: number; name: string } | null
  synced_at: string | null
  sync_error: string | null
  class: FormalabClass | null
}

export interface FormalabWorkOrderLink {
  eligible: boolean
  can_manage: boolean
  link: FormalabLink | null
}

/** Spec 0423: the Formalab section of a product category. */
export type FormalabFieldType = 'text' | 'date' | 'number' | 'class'

export interface FormalabFieldMapPair {
  formalab_field: string
  attribute_code: string
}

export interface FormalabCategoryField {
  key: string
  type: FormalabFieldType
  /** The Formalab class chosen on the work order (edition_id): the work order finds its edition from it. */
  is_key: boolean
  compatible_types: string[]
  /** Set on the key field: only relation attributes towards this entity type are offered (spec 0426). */
  relation_entity_type: string | null
  suggested_attribute_code: string | null
}

export interface FormalabCategoryAttribute {
  code: string
  name: string
  type: string
  /** Target entity type of a relation attribute, null for any other type. */
  relation_entity_type: string | null
}

export interface FormalabCategoryRef {
  id: number
  name: string
}

export interface FormalabCategorySettings {
  is_root: boolean
  /** Effective: the branch root decides it. */
  enabled: boolean
  enabled_source_category: FormalabCategoryRef | null
  own_field_map: boolean
  /** Effective: own, else the nearest ancestor's. */
  field_map: FormalabFieldMapPair[]
  field_map_source_category: FormalabCategoryRef | null
  fields: FormalabCategoryField[]
  attributes: FormalabCategoryAttribute[]
  can_manage: boolean
}

export interface FormalabCategorySettingsPayload {
  /** Root only: a child inherits it. */
  enabled?: boolean
  /** null = no map of its own (a child inherits its ancestor's). */
  field_map: FormalabFieldMapPair[] | null
}
