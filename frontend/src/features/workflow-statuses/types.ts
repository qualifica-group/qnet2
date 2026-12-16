import type { ResponsibleIdKey } from '@/features/company-sites/types'

/**
 * Domain-agnostic shape of one editable workflow-status row, shared by the
 * quote and the work-order configurators. Each domain narrows `group` and
 * `system_key` to its own vocabulary (see `quote-workflows/types.ts`) and
 * opts into the optional per-domain fields: `requires_note` (quotes) and
 * `progress_percentage` (work orders).
 */
export interface WorkflowStatusFormRow {
  /** String identity `<SortableList>` requires; `statusId` is the persisted backend id. */
  id: string
  statusId?: number
  name: string
  description: string | null
  color: string | null
  group: string
  system_key: string | null
  /** Quote workflows only (spec 0404): the system status this working status links; `group` then derives from it server-side. */
  quote_system_status_id?: number | null
  requires_note?: boolean
  /** Quote workflows only (spec 0419): the email sent when a user moves an offer into this status, null = none. */
  notify?: WorkflowStatusNotify | null
  progress_percentage?: number | null
}

/** The email a working status sends (spec 0419, backend `WorkflowStatusNotify`). */
export interface WorkflowStatusNotify {
  subject: string
  message: string
  /** The offer's Supervisore, Operatore and Gestori Account. */
  record_team: boolean
  user_ids: number[]
  role_ids: number[]
  emails: string[]
  /** Responsibles of the offer's site (spec 0463); absent on old rows. */
  site_responsibles?: ResponsibleIdKey[]
}

/** The row fields the editor may patch (everything but the row identity and its pinned `system_key`). */
export type WorkflowStatusRowPatch<R extends WorkflowStatusFormRow = WorkflowStatusFormRow> = Partial<
  Pick<R, 'name' | 'description' | 'color' | 'group' | 'quote_system_status_id' | 'requires_note' | 'notify' | 'progress_percentage'>
>

/** One entry of the group select; `label` is already translated by the domain that owns the vocabulary. */
export interface WorkflowStatusGroupOption {
  value: string
  label: string
  /** Soft-badge classes shown for a pinned (system) row, whose group is read-only. */
  badgeClassName: string
}

/** One entry of the "Stato di sistema" select that replaces the group select on quote workflows (spec 0404). */
export interface WorkflowSystemStatusOption {
  id: number
  label: string
  color: string | null
  behavior: string
  /** Mandatory rows (`open`/`closed_won`/`closed_lost`): a pinned workflow row shows the option with its own key. */
  systemKey: string | null
}
