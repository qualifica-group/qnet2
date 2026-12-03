/**
 * Document checklists types (spec 0403 frozen `data_contract`). The list is
 * synchronized asynchronously to DocumentiOk: `sync_status` tracks it.
 */

import type { ResourcePermissions } from '@/features/authorization/types'

/** Allowed upload file types, same set as the backend `DocumentChecklistFileType` enum. */
export const DOCUMENT_CHECKLIST_FILE_TYPES = [
  'pdf',
  'jpg',
  'jpeg',
  'png',
  'webp',
  'heic',
  'docx',
  'odt',
  'txt',
] as const

export type DocumentChecklistFileType = (typeof DOCUMENT_CHECKLIST_FILE_TYPES)[number]

export type DocumentChecklistSyncStatus = 'pending' | 'synced' | 'failed'
export type DocumentChecklistSyncOperation = 'upsert' | 'delete'
export type DocumentChecklistSyncOutcome = 'success' | 'failed' | 'retrying'

/** Checklist entry as returned by the backend; the array order is the display order. */
export interface DocumentChecklistItem {
  id: number
  name: string
  description: string | null
  /** Index into the checklist `sections`; null = no group ("Altri documenti"). */
  section_index: number | null
  is_required: boolean
  allowed_file_types: DocumentChecklistFileType[]
  max_file_size_kb: number
  min_files: number
  max_files: number
  validation_prompt: string | null
  max_age_days: number | null
  /** Name of the AI-extracted date field (snake_case); only with `max_age_days`. */
  date_field: string | null
}

/** Entry in a create/update request: `id` is null for a new entry. */
export interface DocumentChecklistItemPayload extends Omit<DocumentChecklistItem, 'id'> {
  id: number | null
}

/** Group of documents (specs 0427, 0448); in a request `id` is null for a new group and the array is in tree order (depth-first). */
export interface DocumentChecklistSection {
  id: number
  name: string
  description: string | null
  /** Index of the parent in `sections` (tree order); null = first level (spec 0448). */
  parent_index: number | null
  /** 1 (first level) to 4; response only. */
  depth: number
}

export interface DocumentChecklistSectionPayload extends Omit<DocumentChecklistSection, 'id' | 'depth'> {
  id: number | null
}

/** Category of a checklist as embedded in it (spec 0410). */
export interface DocumentChecklistCategoryRef {
  id: number
  name: string
}

/** Checklist as returned by show/store/update/activation (envelope `data`). */
export interface DocumentChecklist {
  id: number
  name: string
  code: string
  description: string | null
  /** Optional category (spec 0410); null = uncategorized. */
  category: DocumentChecklistCategoryRef | null
  is_active: boolean
  /** True once synced successfully: the code is then read-only. */
  code_locked: boolean
  sync_status: DocumentChecklistSyncStatus
  sync_error: string | null
  synced_at: string | null
  sections: DocumentChecklistSection[]
  items: DocumentChecklistItem[]
  created_at: string
  updated_at: string
}

/** A `DocumentChecklist` carrying the actor's authorization metadata (envelope `permissions`). */
export interface DocumentChecklistWithPermissions extends DocumentChecklist {
  permissions: ResourcePermissions
}

/** Body of POST /document-checklists and PUT /document-checklists/{id} (full replacement). */
export interface DocumentChecklistPayload {
  name: string
  code: string
  description: string | null
  category_id: number | null
  is_active: boolean
  sections: DocumentChecklistSectionPayload[]
  items: DocumentChecklistItemPayload[]
}

/** One outbound DocumentiOk call (GET /document-checklists/{id}/sync-logs). */
export interface DocumentChecklistSyncLog {
  id: number
  operation: DocumentChecklistSyncOperation
  outcome: DocumentChecklistSyncOutcome
  /** Null on network error or when the connection is not configured. */
  http_status: number | null
  attempt: number
  message: string | null
  created_at: string
}

/** Response of POST /document-checklists/sync-all (spec 0410). */
export interface SyncAllResult {
  queued: number
  queued_categories: number
}

/** Saved connection: token and webhook secret are never returned, only whether they are set (spec 0428). */
export interface DocumentiOkSettings {
  base_url: string | null
  has_token: boolean
  has_webhook_secret: boolean
  /** Absolute URL of the inbound webhook endpoint, to paste in DocumentiOk. */
  webhook_url: string
  updated_at: string | null
}

/** Body of PUT /documenti-ok/settings; an omitted token or webhook secret leaves the saved one unchanged. */
export interface UpdateDocumentiOkSettingsPayload {
  base_url: string
  token?: string
  webhook_secret?: string
}

/** Outcome of POST /documenti-ok/settings/test. */
export interface DocumentiOkConnectionTest {
  ok: boolean
  http_status: number | null
  message: string
}
