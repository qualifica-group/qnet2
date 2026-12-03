/**
 * Quotes CRUD types. The generic table types (columns/filters/actions/rows)
 * live in `features/table/types.ts`; this file holds only what is genuinely
 * quotes-specific. Source of truth: spec 0065 frozen `data_contract`.
 *
 * Decimal columns (`quantity`, `unit_price`, `net_amount`, `vat_amount`,
 * `total_amount`, the `summary` amounts, `vat_rate.rate`) are `decimal(...)`
 * casts server-side: Laravel serializes them as numeric STRINGS, never JS
 * numbers (mirrors `ProjectDetail.total_budget`/`ProductDetail.cost`). Every
 * such field is typed `string` here; convert with `Number(...)` only at the
 * point of calculation/formatting (see `quote-totals.ts`).
 */

import type { LayoutBlob } from '@/features/attributes/attribute-layout-types'
import type { ProductLine } from '@/features/product-lines/types'
import type { CustomFieldValue } from '@/features/custom-fields/types'
import type { ReferentRef } from '@/features/referents/types'
import type { RewardAssignmentRef } from '@/features/rewards/types'
import type { ResourcePermissions } from '@/features/authorization/types'
import type { ModuleCreateParams } from '@/features/modules/types'
import type { ContractedQuoteFlags } from '@/features/quotes/contracted-quote'
import type { QuoteLine, QuoteLineInput, QuoteRelationRef } from '@/features/quotes/quote-line-types'

/**
 * Line + line-commission types now live in `quote-line-types.ts` (engineering.md
 * §6 size limit, spec 0144); re-exported here so every existing
 * `from '@/features/quotes/types'` import keeps working unchanged.
 */
export type {
  QuoteCommissionOrigin,
  QuoteCommissionRecipientType,
  QuoteCommissionRecipient,
  QuoteCommissionRecipientMap,
  QuoteCommissionContext,
  QuoteRelationRef,
  QuoteLineCommission,
  QuoteLineCommissionInput,
  QuoteLineCategoryRef,
  QuoteLineProductRef,
  QuoteLineVatRateRef,
  QuoteLineUnitOfMeasureRef,
  QuoteLine,
  QuoteLineInput,
} from '@/features/quotes/quote-line-types'

/**
 * The quotes table's `alert` column (spec 0102 D-4): calculated at read
 * time, never persisted; `null` when the offer has at least one REVENUE
 * line. Mirrors `ContractAlert`'s shape, own type since the two domains'
 * alert enums are unrelated.
 */
export type QuoteAlert = 'missing_offer_lines' | null

/**
 * A manager ref carrying its static "G.A. n" `position` (1-based) on top of
 * the person ref (spec 0087, mirrors `OpportunityManagerRef`).
 */
export interface QuoteManagerRef {
  id: number
  name: string
  position: number
}

/**
 * The linked sede operativa's identity, as exposed by
 * `QuoteResource.operational_site` (mirrors `ProjectOperationalSiteRef`):
 * `operational_sites` has no `name` column — the site IS its primary address,
 * composed server-side as "{line1} - {city}".
 */
export interface QuoteOperationalSiteRef {
  id: number
  label: string
}

/**
 * A row of the workflow status set governing this quote (spec 0083), as exposed
 * by `QuoteResource.quote_workflow_status` and `.quote_workflow_statuses`. The
 * FK is NOT NULL: every quote always carries one of these. `requires_note`
 * makes the note mandatory when this row is the transition TARGET.
 */
export interface QuoteWorkflowStatusRef {
  id: number
  name: string
  color: string | null
  description: string | null
  group: string
  requires_note: boolean
}

/**
 * The system status of a quote (spec 0404): the one Offerte shows and edits.
 * It is never stored on the quote, it is the system status linked by the
 * working status the quote holds (Gestione Richieste edits that one).
 */
export interface QuoteSystemStatusRef {
  id: number
  name: string
  color: string | null
  behavior: string
}

/**
 * An option of the system status select for THIS quote (spec 0404 A-D7):
 * only the system statuses with a linked working status in the quote's
 * resolved set. `requires_note` makes the note mandatory when it is the TARGET.
 */
export interface QuoteSystemStatusOption extends QuoteSystemStatusRef {
  requires_note: boolean
}

/** One side (`revenue`/`cost`) of the persisted economic summary (D-9). */
export interface QuoteAmountBreakdown {
  net: string
  vat: string
  gross: string
}

/**
 * The quote's persisted economic summary (D-5/D-9): imponibile, IVA e totale
 * affiancati per offerta e costi, più il margine SULL'IMPONIBILE
 * (ricavi netti - costi netti, può essere negativo, D-5).
 */
export interface QuoteSummary {
  revenue: QuoteAmountBreakdown
  /** Spec 0412: absent without `permissions.actions.view_costs`, like `margin`. */
  cost?: QuoteAmountBreakdown
  margin?: { net: string }
  commissions?: Record<'commercial' | 'commercial_partner' | 'reporter' | 'supervisor' | 'supplier', string>
  /**
   * Spec 0099 (D-6/D-7): the REVENUE lines' imponibile grouped by the
   * typology of their product — one entry per CONFIGURED typology, ordered by
   * name and zero-filled, so a typology with no line in this offer still
   * shows at 0.00. Sums to `revenue.net` by construction.
   */
  product_typologies: QuoteTypologyTotal[]
}

/** One bucket of the per-typology offer summary (spec 0099). */
export interface QuoteTypologyTotal {
  id: number
  name: string
  /** Badge colour token (spec 0204 D-4). */
  color: string
  /** decimal(15,2) as a string, like every other amount in the summary block. */
  net: string
}

/**
 * Single quote detail returned by GET/POST/PATCH /quotes (envelope `data`).
 * Matches `QuoteResource`. `commercial`/`reporter`/`supervisor` — and, since
 * the 2026-07-30 directive, `operational_site` — are a SNAPSHOT (D-3):
 * precompiled from the opportunity at creation, then freely editable on the
 * quote itself, never re-derived from the opportunity again. `company`/
 * `company_site` have no opportunity counterpart: always picked by hand.
 */
/** Spec 0404 B-D5: names stored at transfer time, `transferred_at` ISO 8601. */
export interface QuoteRegistryTransfer {
  from_registry_name: string | null
  to_registry_name: string | null
  transferred_at: string | null
  causer_name: string | null
}

export interface QuoteDetail extends ContractedQuoteFlags {
  id: number
  /** Legacy id; sent only to an actor allowed to see it (`legacy-ids.view`). */
  old_id?: number | null
  code: string
  title: string
  /** Spec 0228: the offer's own date, `Y-m-d`, always set. */
  quote_date: string
  /** Spec 0349 "Data ricontatto": `Y-m-d`, optional. */
  follow_up_date: string | null
  opportunity_id: number
  opportunity: QuoteRelationRef
  /** Spec 0404 B-D5: the latest move to another anagrafica, `null` when never moved. */
  registry_transfer: QuoteRegistryTransfer | null
  /**
   * Read-only projection of the parent Opportunity (user directive
   * 2026-08-31): its anagrafica, referente, righe
   * funzione-aziendale/categoria-prodotto and note generali. `quotes` carries
   * no such column and none of them is writable from the offer — the detail
   * only displays them as the context of the record it belongs to. Optional
   * for the same fixture-compatibility reason as the other additive fields
   * below; treat a missing key the same as `null`/`[]`.
   */
  registry?: QuoteRelationRef | null
  referent?: ReferentRef | null
  product_lines?: ProductLine[]
  general_notes?: string | null
  quote_system_status_id: number | null
  quote_system_status: QuoteSystemStatusRef | null
  /** The options resolved by the backend for THIS quote, in `sort_order`: the select never offers anything outside them. */
  quote_system_statuses: QuoteSystemStatusOption[]
  commercial_id: number | null
  commercial: QuoteRelationRef | null
  commercial_partner_id: number | null
  commercial_partner: QuoteRelationRef | null
  reporter_id: number | null
  reporter: QuoteRelationRef | null
  supervisor_id: number | null
  supervisor: QuoteRelationRef | null
  /**
   * Spec 0087: the offer's own filled G.A. slots, ordered `{id, name,
   * position}` cards, mirrors `OpportunityDetail.managers`. Optional for the
   * same fixture-compatibility reason as `OpportunityDetail`'s own additive
   * fields — treat a missing key the same as `[]`.
   */
  managers?: QuoteManagerRef[]
  /**
   * Spec 0087 (D-8): G.A. labels resolved from the offer's own REVENUE-line
   * product categories, falling back to the Opportunity's while it has none
   * yet. `{}` when not resolvable. Optional, same convention as above.
   */
  manager_labels?: Record<string, string>
  /**
   * Spec 0087 (D-3): the G.A.2 slot's occupant, denormalized — the Gestione
   * Richieste ownership key (`RequestManagementScope`). Optional, same
   * convention as above; treat a missing key the same as `null`.
   */
  operator_id?: number | null
  /**
   * Spec 0087 (D-7): whether this offer's G.A. are kept identical to its
   * Opportunity's (bidirectional sync on the offerta-unica + gestione-singola
   * categories), feeding the informational banner. Optional, same convention
   * as above; treat a missing key the same as `false`.
   */
  managers_synchronized?: boolean
  company_id: number | null
  company: QuoteRelationRef | null
  company_site_id: number | null
  company_site: QuoteRelationRef | null
  operational_site_id: number | null
  operational_site: QuoteOperationalSiteRef | null
  source_id: number | null
  source: QuoteRelationRef | null
  /**
   * The document-generation layout (spec 0070 D-3): a snapshot picked at
   * create time from the `quotes` module's active default, freely editable,
   * `null` only when the module had no default AND the user never picked
   * one. Resolved again at generation time if still `null` (D-3) — this
   * field is a convenience default, not the generation-time source of truth.
   */
  layout_id: number | null
  layout: QuoteRelationRef | null
  /**
   * The agreed payment modality (directive 2026-07-30), picked from the
   * `payment-methods` lookup. Unlike `layout_id` it is never defaulted nor
   * inherited from the opportunity: `null` until someone picks one.
   */
  payment_method_id: number | null
  payment_method: QuoteRelationRef | null
  internal_notes: string | null
  /**
   * Spec 0059 D-3, extended to the Offerta origin (directive 2026-08-31): the
   * buoni assigned to THIS offer's Segnalatore (`reporter_id`), ordered by
   * `reward_type.name`. Same shape the Opportunita' emits, so the shared
   * `ReporterRewardsField` hydrates identically from either record. Optional
   * for fixture compatibility, exactly like `OpportunityDetail.rewards`.
   */
  rewards?: RewardAssignmentRef[]
  /**
   * Spec 0315: il Contratto nato da questa offerta (chiusa positiva), `null`
   * se non ne esiste uno. Opzionale per le fixture esistenti, come `rewards`.
   */
  contract_id?: number | null
  /** Spec 0442 D-4: won, no contract yet, born when the first product is added. Optional for fixtures. */
  contract_awaits_product?: boolean
  /** Spec 0084: i valori raccolti, uno per `code` applicabile. `{}` quando vuoto. */
  attribute_values: Record<string, CustomFieldValue>
  /** Il set risolto dalle categorie dei prodotti delle righe offerta, contesto `quote`. */
  applicable_attributes: ApplicableAttributeSummary[]
  /** Layout multi-categoria (spec 0062); `null` -> rendering flat. */
  attribute_layout: LayoutBlob | null
  /**
   * Lo stesso layout risolto per il DETTAGLIO (FormMode::View, fallback sul
   * layout condiviso). Opzionale per le fixture esistenti; assente = flat.
   */
  attribute_view_layout?: LayoutBlob | null
  offer_lines: QuoteLine[]
  /** Spec 0437 D-7: the roots the offer rows may use; [] = any. */
  offer_root_categories?: QuoteRootCategoryRef[]
  /** Spec 0437 D-5: create responses only, every offer created (one per root). */
  created_quote_ids?: number[]
  /** Spec 0412: absent without `permissions.actions.view_costs`. */
  cost_lines?: QuoteLine[]
  summary: QuoteSummary
  created_at: string
  updated_at: string
}

/**
 * A `QuoteDetail` carrying the actor's authorization metadata for this
 * instance (spec 0004), as returned by `GET /quotes/{id}`. Used to seed the
 * edit form's `ResourcePermissionsProvider` without a second request.
 */
export interface QuoteDetailWithPermissions extends QuoteDetail {
  permissions: ResourcePermissions
}

/** One `rewards` row of the create/update payload (spec 0059 §4): only the type id travels — the beneficiary and the date are server-derived. */
export interface QuoteRewardInput {
  reward_type_id: number
}

/**
 * Payload for POST /quotes (create). `code` mirrors the product/project
 * pattern (D-13/D-1b): omitted/empty falls back to server-side sequential
 * generation (`QUO-{seq:4}`). `commercial_id`/`reporter_id`/`supervisor_id`,
 * when omitted, are inherited from the opportunity server-side (D-3).
 */
export interface CreateQuotePayload {
  code?: string | null
  /** Spec 0171 rev.2: omitted/`null` = the automatic `<code> - <products>` title. */
  title?: string | null
  /** Spec 0228: omitted = today server-side; never `null`. */
  quote_date?: string
  /** Spec 0349: `null` = no date (and clears it on update). */
  follow_up_date?: string | null
  opportunity_id: number
  /** Omitted on create: the backend assigns the `open` row of the set it resolves (AC-020). Never sent together with `quote_workflow_status_id`. */
  quote_system_status_id?: number | null
  /** Mandatory only when the TARGET status carries `requires_note` (AC-023); never persisted on the quote. */
  note?: string | null
  /** Spec 0084: merge SPARSO server-side — i `code` assenti conservano il valore precedente. */
  attribute_values?: Record<string, CustomFieldValue>
  commercial_id?: number | null
  commercial_partner_id?: number | null
  reporter_id?: number | null
  supervisor_id?: number | null
  /**
   * Spec 0087 (D-1/D-5/D-11): ordered, gap-aware G.A. slots — index+1 = G.A.
   * n, `null` = empty slot. On create, omitted means "inherit the
   * Opportunity's own G.A. at the same positions"; on update, omitted means
   * "leave untouched" and any array (even `[]`) is a full-replace sync.
   */
  manager_slots?: (number | null)[]
  /**
   * Spec 0087 (D-6): confirms widening the Opportunity's own G.A. with
   * whoever the offer picked outside it, after a 422 appartenenza refusal.
   * Default false.
   */
  promote_managers_to_opportunity?: boolean
  company_id?: number | null
  company_site_id?: number | null
  /** When omitted, inherited from the opportunity server-side (directive 2026-07-30), like the 3 roles above. */
  operational_site_id?: number | null
  /** Spec 0332: the Fonte, prefilled client-side from the opportunity's lead; no server default. */
  source_id?: number | null
  /** When omitted, resolved server-side to the `quotes` module's active default layout, if any (spec 0070 D-3). */
  layout_id?: number | null
  /** No server-side default: omitted means "no payment method" (directive 2026-07-30). */
  payment_method_id?: number | null
  internal_notes?: string | null
  /**
   * Spec 0059 `sync_semantics`: a full-replace SET of reward-type ids for the
   * offer's Segnalatore. Omitted leaves the persisted assignments untouched,
   * `[]` clears them all. Never inherited from the Opportunita' on create
   * (directive 2026-08-31).
   */
  rewards?: QuoteRewardInput[]
  /** Full-replace, max 200 rows (D-8/AC-035); always sent in full on create. */
  offer_lines?: QuoteLineInput[]
  cost_lines?: QuoteLineInput[]
}

/**
 * Payload for PATCH /quotes/{id} (partial update). `opportunity_id` is
 * PROHIBITED (immutable, AC-025); `code` is absent from `rules()` entirely
 * (immutable, read-only ceiling once persisted, AC-069) — both are omitted
 * from this type, not merely optional. `offer_lines`/`cost_lines`, when
 * present, REPLACE the full existing set of that type (D-8/AC-036); omitting
 * the key leaves the set untouched.
 */
export type UpdateQuotePayload = Partial<Omit<CreateQuotePayload, 'opportunity_id' | 'code'>>

/**
 * Discriminated form mode shared by the form hook/meta-resolver and
 * `QuoteForm`. `create.params` carries a preset `opportunity_id` (spec 0067
 * AC-050) when the form opens from a context that already knows the
 * Opportunity — the `ModuleCreateParams` mechanism (spec 0045), mirroring
 * `OpportunityFormMode`'s `lead_id` via `mode.params`.
 */
export type QuoteFormMode =
  | { type: 'create'; params?: ModuleCreateParams }
  | { type: 'edit'; quote: QuoteDetailWithPermissions }

/**
 * The only mode the create form renders (spec 0197): a persisted quote is
 * edited in place on its detail, which drives `useQuoteForm` in `edit` mode.
 */
export type QuoteCreateFormMode = Extract<QuoteFormMode, { type: 'create' }>

/** A single labeled choice of an enum-type Attribute (spec 0049). */
export interface AttributeOptionRef {
  value: string
  label: string
  color: string | null
}

/**
 * Spec 0084: summary of ONE Attribute applicable to this quote — the union,
 * dedup-per-`code`, of the effective Attributes of every OFFER LINE's product
 * category, in context `quote` — as exposed by
 * `QuoteResource.applicable_attributes`. Kept LOCAL rather than imported from
 * `features/opportunities` to keep the two modules decoupled; it mirrors the
 * same shape by frozen contract, not by import.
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
  options: AttributeOptionRef[]
}

/**
 * Wire shape of POST /api/quotes/form-context (spec 0084, D-5): the dynamic
 * fields the products picked so far resolve to, for a quote that may not be
 * saved yet.
 */
/** A root product category ("categoria madre") by name (spec 0437). */
export interface QuoteRootCategoryRef {
  id: number
  name: string
}

export interface QuoteFormContext {
  applicable_attributes: ApplicableAttributeSummary[]
  attribute_layout: LayoutBlob | null
  /** Spec 0437 D-6: the roots a creation would split into (one offer each); absent/[] = one offer. */
  split_roots?: QuoteRootCategoryRef[]
}

