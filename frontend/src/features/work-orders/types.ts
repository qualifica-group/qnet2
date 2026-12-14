/**
 * Work orders ("Commesse") CRUD types. The generic table types (columns/
 * filters/actions/rows) live in `features/table/types.ts`; this file holds
 * only what is genuinely work-orders-specific. Source of truth: spec 0093
 * frozen `data_contract` (`WorkOrderDetail`).
 */

import type { ResourcePermissions } from '@/features/authorization/types'
import type { LayoutBlob } from '@/features/attributes/attribute-layout-types'
import type { CustomFieldValue } from '@/features/custom-fields/types'
import type { ProductLine } from '@/features/product-lines/types'
import type { ReferentRef } from '@/features/referents/types'
import type { PrimaryContact } from '@/features/table/types'
import type { ContractPaymentStatusRef } from '@/features/work-order-contract-data/types'

/** `App\Enums\WorkOrderType` (D-10): "Lavorazione" / "Progetto" live only in i18n. */
export type WorkOrderType = 'processing' | 'project'

/** `App\Enums\WorkOrderWorkPhase` (spec 0395): the persisted status of the commessa, the legacy `orders.status`. */
export type WorkOrderWorkPhase = 'to_plan' | 'in_progress' | 'completed' | 'cancelled' | 'terminated'

/** The status badge shape: the working phase plus the forced-closure flag. */
export interface WorkOrderStatus {
  value: WorkOrderWorkPhase
  is_force_closed: boolean
}

/** `App\Enums\WorkOrderStatus` group of a working status (spec 0322 D-7). */
export type WorkOrderWorkflowStatusGroup = 'open' | 'in_progress' | 'completed' | 'closed'

/**
 * One "Stato lavorazione" row (spec 0322). `system_key` pins the three system
 * rows; `progress_percentage` is the 0..100 advancement the status stands for.
 */
export interface WorkOrderWorkflowStatusRef {
  id: number
  name: string
  description: string | null
  color: string | null
  group: WorkOrderWorkflowStatusGroup
  system_key: 'open' | 'completed' | 'closed' | null
  progress_percentage: number | null
  sort_order?: number
}

/** A user projection for the Responsabili set (spec 0096, D-1). */
export interface WorkOrderSupervisor {
  id: number
  name: string
  /** The person's photo (data URI), `null` without one; optional so older fixtures stay valid. */
  avatar_url?: string | null
}

/**
 * One Partecipante (spec 0096, D-3) with its 1-based slot `position`; gaps in
 * the sequence are meaningful and reconstructed by `managerSlotsFromRefs`.
 */
export interface WorkOrderParticipant {
  id: number
  name: string
  /** As on `WorkOrderSupervisor`. */
  avatar_url?: string | null
  position: number
}

/** `quote.code`/`quote.title` projection, hydrated for the "Offerta collegata" field/link (D-2). */
export interface WorkOrderQuoteRef {
  id: number
  code: string
  title: string
}

/**
 * `WorkOrderResource.contract` projection: the Contratto born from the linked
 * quote (`code`/`title` are the quote's own, as on the Contract detail),
 * `null` while the quote has not been won. `expiry_date` (`Y-m-d`) is the
 * contract's own, read-only on the commessa.
 */
export interface WorkOrderContractRef {
  id: number
  code: string
  title: string
  expiry_date: string | null
}

/**
 * One entry of `WorkOrderResource.source_quotes` (spec 0267 D-7): an offer the
 * work order's lines come from. Always at least one entry; the single-offer
 * fields of the resource are `null` when there is more than one.
 */
export interface WorkOrderSourceQuote {
  id: number
  code: string
  title: string | null
  contract: { id: number } | null
  registry: { id: number; name: string } | null
  company: { id: number; name: string } | null
}

/**
 * `WorkOrderResource.task_template` projection (spec 0124 D-9): the Modello
 * di Task used to generate this work order's tasks, immutable after create
 * (D-5) — shown read-only once set, never re-picked.
 */
export interface WorkOrderTaskTemplateRef {
  id: number
  name: string
}

/** A quote line's product live identity (D-8: a quote line has no description of its own). */
export interface WorkOrderQuoteLineProduct {
  id: number
  code: string
  name: string
}

/** One `quote_line_work_order` pivot row, projected through its `quote_line`. */
export interface WorkOrderQuoteLine {
  id: number
  sort_order: number
  product: WorkOrderQuoteLineProduct | null
  /** The product's typology (Consulenza, Ente...), badged on the line's payment status. Optional so older fixtures stay valid. */
  typology?: { id: number; code: string; name: string; color: string } | null
  /** Spec 0267: the client of the line's own offer, shown on the line of a multi-offer work order. */
  registry: { id: number; name: string } | null
  /** Spec 0403: the line's payment status in THIS commessa. Optional so older fixtures stay valid. */
  payment_status?: ContractPaymentStatusRef | null
}

/** A single labeled choice of an enum-type Attribute (spec 0049), local per module (mirrors `quotes.AttributeOptionRef`). */
export interface WorkOrderAttributeOptionRef {
  value: string
  label: string
  color: string | null
}

/**
 * Spec 0098: summary of ONE Attribute applicable to this work order — the
 * union, dedup-per-`code`, of the effective Attributes of every product
 * category the work order's OWN quote lines cover, in context `work_order` —
 * as exposed by `WorkOrderResource.applicable_attributes`. Kept LOCAL rather
 * than imported from `features/quotes` to keep the two modules decoupled; it
 * mirrors the same shape by frozen contract, not by import.
 */
export interface ApplicableAttributeSummary {
  id: number
  code: string
  name: string
  type: string
  description: string | null
  help_text: string | null
  placeholder: string | null
  icon: string | null
  config: Record<string, unknown> | null
  relation_target: Record<string, unknown> | null
  is_required: boolean
  /** True when the field is shared between the offer and its work orders (spec 0425). */
  is_synced: boolean
  sort_order: number
  options: WorkOrderAttributeOptionRef[]
}

/**
 * Wire shape of POST /api/work-orders/form-context (spec 0098, D-7): the
 * dynamic fields the quote lines picked so far resolve to, for a work order
 * that may not be saved yet — serves both the work order form and the
 * contract's "Programma" dialog.
 */
/** An attribute owned by an integration (e.g. written from an external service), with the source's name. */
export interface LockedAttribute {
  code: string
  source: string
}

export interface WorkOrderFormContext {
  applicable_attributes: ApplicableAttributeSummary[]
  attribute_layout: LayoutBlob | null
  /** Owned by an integration: read-only, marked with the source's name. */
  locked_attributes: LockedAttribute[]
}

/**
 * Single work order detail returned by GET/POST/PATCH /work-orders (envelope
 * `data`). Matches `WorkOrderResource`.
 */
export interface WorkOrderDetail {
  id: number
  /** Legacy id; sent only to an actor allowed to see it (`legacy-ids.view`). */
  old_id?: number | null
  /** `COM-0001`, unique, immutable after create (D-1). */
  code: string
  title: string
  /** Spec 0215 D-2: false = automatic `<code> - <products>` title, recomputed when the lines change. */
  title_is_manual: boolean
  type: WorkOrderType
  status: WorkOrderStatus
  /** Spec 0321 D-1: sum of the manual progress increments (can exceed 100 on legacy data, 0 when none). */
  completion_percentage: number
  /** Spec 0321: `Y-m-d` of that latest entry, `null` when none; optional like `registry`, so older fixtures stay valid. */
  completion_recorded_on?: string | null
  is_force_closed: boolean
  force_close_reason: string | null
  /** Spec 0322: the "Stato lavorazione", separate from the computed `status`. */
  work_order_workflow_status_id: number
  work_order_workflow_status: WorkOrderWorkflowStatusRef
  /** The set resolved for THIS work order: the picker never offers anything outside it (422 otherwise). */
  work_order_workflow_statuses: WorkOrderWorkflowStatusRef[]
  /**
   * Spec 0146 D-8/AC-023: task of this commessa NOT closed, counted WITHOUT
   * visibility (the actor may not see all of them) — the exact set the
   * force-close side effect would flip to `ClosedNegative`. Drives the
   * closure confirmation's warning (`WorkOrderClosureSection`, AC-032).
   */
  open_tasks_count: number
  /** `Y-m-d` (spec 0096): a commessa always has a start date. */
  start_date: string
  callback_date: string | null
  /** Spec 0438: "Data di assegnazione", `Y-m-d`; today when a Responsabile is added. */
  assignment_date: string | null
  /** "Responsabili": at least one, ordered by name server-side. */
  supervisors: WorkOrderSupervisor[]
  /** "Partecipanti": the ordered team, gaps preserved via `position`. */
  participants: WorkOrderParticipant[]
  description: string | null
  /** Spec 0267 D-7: true when the lines come from more than one offer (the single-offer fields below are then null). */
  is_multi_quote: boolean
  /**
   * Spec 0431: a project work order born without any offer; its client,
   * company, sites and `product_lines` are its own and edited on the detail.
   * Optional so the pre-existing fixtures stay valid; missing reads as false.
   */
  is_standalone?: boolean
  /** Spec 0267 D-7: always present, one element on a single-offer work order. */
  source_quotes: WorkOrderSourceQuote[]
  /** = `quote.code`, derived, read-only (D-2); `null` on a multi-offer work order. */
  contract_number: string | null
  quote: WorkOrderQuoteRef | null
  /** The detail names this record, not the offer underneath it. */
  contract: WorkOrderContractRef | null
  /**
   * Spec 0173: the client reached through `quote.opportunity`, whose documents
   * the detail mounts read-only. Optional (like `QuoteDetail.registry`) so the
   * pre-existing fixtures stay valid; a missing key reads as `null`. Task
   * 428287: with its primary contacts (empty without `registries.view`).
   */
  registry?: { id: number; name: string; primary_contacts?: PrimaryContact[] } | null
  /**
   * Spec 0400: the legacy "Info cliente" block of that client, `null` without a
   * single-offer client. Optional like `registry`. Address, fiscal ids and
   * contacts are empty without `registries.view` / `referents.view`.
   */
  client_info?: WorkOrderClientInfo | null
  /**
   * Societa' e sedi of the linked quote, the same live projection the Contract
   * detail shows (`ContractResource`). Optional like `registry`; a missing key
   * reads as `null`. The operational site has no name: `label` is its address.
   */
  company?: { id: number; name: string } | null
  company_site?: { id: number; name: string } | null
  operational_site?: { id: number; label: string } | null
  /**
   * Spec 0331: the offer's data, read-only, projected through the single
   * `quote` (null / `[]` on a multi-offer work order). Optional like
   * `registry`: a missing key reads the same as null / `[]`.
   */
  source?: { id: number; name: string } | null
  product_lines?: ProductLine[]
  /** Spec 0431 (D-17): the products of a work order born without an offer, in place of offer lines; `[]` otherwise. */
  products?: WorkOrderProductRef[]
  quote_lines: WorkOrderQuoteLine[]
  /** Spec 0124 D-9: `null` when the commessa was not generated from a Modello di Task. */
  task_template: WorkOrderTaskTemplateRef | null
  /** Spec 0098: i valori raccolti, uno per `code` applicabile. `{}` quando vuoto. */
  attribute_values: Record<string, CustomFieldValue>
  /** Il set risolto dalle categorie dei prodotti delle righe della commessa, contesto `work_order`. */
  applicable_attributes: ApplicableAttributeSummary[]
  /** Layout multi-categoria (spec 0062); `null` -> rendering flat. */
  attribute_layout: LayoutBlob | null
  /** Owned by an integration: shown read-only with the source's name, refused on write. */
  locked_attributes: LockedAttribute[]
  created_at: string
  updated_at: string
}

/** Spec 0400: the client's "Info cliente" block on the commessa detail (`WorkOrderResource::client_info`). */
export interface WorkOrderClientInfo {
  legal_address: string | null
  vat_number: string | null
  tax_code: string | null
  tags: string[]
  /** Email then PEC, the primary first. */
  emails: PrimaryContact[]
  phones: PrimaryContact[]
  /** Spec 0408: [Referente 1 = the anagrafica's principale, Referente 2 = its secondario], null when missing. */
  referents: (ReferentRef | null)[]
  commercial: ReferentRef | null
  commercial_partner: ReferentRef | null
  sectors: string[]
  /** The anagrafica's general notes (legacy "Commenti"). */
  comments: string | null
}

/**
 * A `WorkOrderDetail` carrying the actor's authorization metadata for this
 * instance (spec 0004), as returned by `GET /work-orders/{id}` (`show`). Used
 * to seed the edit form's `ResourcePermissionsProvider` without a second
 * request.
 */
export interface WorkOrderDetailWithPermissions extends WorkOrderDetail {
  permissions: ResourcePermissions
}

/** Payload for POST /work-orders (create). */
export interface CreateWorkOrderPayload {
  code?: string | null
  quote_id: number
  /** `null`/absent = automatic title (spec 0215 D-2). */
  title: string | null
  type: WorkOrderType
  start_date: string
  supervisor_ids: number[]
  callback_date?: string | null
  assignment_date?: string | null
  description?: string | null
  is_force_closed?: boolean
  force_close_reason?: string | null
  /** Spec 0324 D-6: a `closed`-group status of the resolved set; used only when forcing the closure. */
  force_close_status_id?: number
  quote_line_ids?: number[]
  /** Ordered, gap-aware slots; `null` is a deliberately empty one. */
  participant_slots?: (number | null)[]
  /** Spec 0098: one key per applicable Attribute `code`; server merges sparsely on update. */
  attribute_values?: Record<string, CustomFieldValue>
  /** Spec 0124 D-9: the optional Modello di Task to generate this commessa's tasks from, create-only (D-5). */
  task_template_id?: number | null
}

/**
 * Payload for PATCH /work-orders/{id} (partial update). `code`/`quote_id` are
 * PROHIBITED at the HTTP level (D-1/D-5): neither is ever a key of this type,
 * so a caller cannot accidentally include it. `task_template_id` is
 * PROHIBITED too (spec 0124 D-5: written only at creation, 422 on PATCH).
 */
export type UpdateWorkOrderPayload = Partial<
  Omit<CreateWorkOrderPayload, 'code' | 'quote_id' | 'task_template_id'>
> &
  Partial<StandaloneWorkOrderReferencesPayload> & {
    /** Spec 0322: update-only, the create resolves the `open` row server-side. */
    work_order_workflow_status_id?: number
  }

/**
 * Spec 0431: the own client, company, sites and business-function rows of a
 * project work order born without an offer (create, and PATCH on that kind only).
 */
export interface StandaloneWorkOrderReferencesPayload {
  registry_id: number
  company_id: number
  company_site_id: number | null
  operational_site_id: number | null
  product_lines: { product_category_id: number }[]
  /** D-17: their categories bring the flexible fields, as offer lines do. */
  product_ids: number[]
}

/** A product of a work order born without an offer (spec 0431, D-17). */
export interface WorkOrderProductRef {
  id: number
  code: string
  name: string
}

/** Payload for POST /project-work-orders (spec 0431): no offer, no lines, the type is always `project`. */
export type CreateStandaloneProjectWorkOrderPayload = Omit<
  CreateWorkOrderPayload,
  'quote_id' | 'quote_line_ids' | 'type' | 'is_force_closed' | 'force_close_reason' | 'force_close_status_id'
> &
  StandaloneWorkOrderReferencesPayload & { title: string }

/**
 * Discriminated form mode shared by the form hook/meta-resolver and the
 * `WorkOrderForm` component.
 */
export type WorkOrderFormMode =
  | { type: 'create' }
  | { type: 'edit'; workOrder: WorkOrderDetailWithPermissions }

/** `App\Enums\WorkOrderPhaseChangeOrigin` (spec 0459 D-2): where the phase change row comes from. */
export type WorkOrderPhaseChangeOrigin = 'app' | 'recovered' | 'legacy_log' | 'legacy_date'

/** One phase change of a work order (spec 0459 `WorkOrderPhaseChangeResource`); `from_phase` null = the birth. */
export interface WorkOrderPhaseChange {
  id: number
  work_order_id: number
  from_phase: WorkOrderWorkPhase | null
  to_phase: WorkOrderWorkPhase
  /** ISO8601 UTC; midnight of the day for `legacy_date`. */
  changed_at: string
  changed_by: { id: number; name: string } | null
  origin: WorkOrderPhaseChangeOrigin
}

/** One manual progress registration of a work order (spec 0321 `data_contract`). */
export interface WorkOrderProgressEntry {
  id: number
  /** The increment of this row, 0..100 (legacy `avanzamento_commesse.percentuale`); the work order total is the sum. */
  percentage: number
  /** `Y-m-d`. */
  recorded_on: string
  created_by: { id: number; name: string } | null
  created_at: string
}

/** Payload for POST /work-orders/{id}/progress-entries: `percentage` is the new TOTAL typed by the user; the server stores the difference. */
export interface CreateProgressEntryPayload {
  percentage: number
  recorded_on: string
}

/** The three fixed recipient groups of "Richiedi aggiornamento" (spec 0352 D-1). */
export type WorkOrderRequestUpdateTarget = 'participants' | 'supervisors' | 'all'

export interface RequestWorkOrderUpdatePayload {
  target: WorkOrderRequestUpdateTarget
  message: string
}
