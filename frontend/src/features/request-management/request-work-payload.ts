import { managerSlotsFromRefs, sameManagerSlots } from '@/lib/utils'
import { seedAttributeValues } from '@/features/attributes/attribute-values'
import { isEqualCustomFieldValue } from '@/features/custom-fields/custom-fields-values'
import type { CustomFieldValue } from '@/features/custom-fields/types'
import type { Address, AddressDraft, ContactDraft, PersonalDataDraft } from '@/features/personal-data/types'
import type { ProductLineRow } from '@/features/product-lines/types'
import { linesToFormValues, originalLineInputs, sameLines, toLineInputs } from '@/features/quotes/quote-line-values'
import { EMPTY_LINE_ROW } from '@/features/quotes/use-quote-lines-field'
import type { QuoteLineFormValues } from '@/features/quotes/quote-schema'
import type { QuoteLine } from '@/features/quotes/types'
import { pickAttributeValues, toProductLinesPayload } from '@/features/request-management/request-create-payload'
import { buildForecastPayload } from '@/features/request-management/request-forecast'
import type { RequestWorkFormValues } from '@/features/request-management/request-work-schema'
import type {
  RequestClientAddressPayload,
  RequestClientContactPayload,
  RequestClientIdentityPayload,
  UpdateRequestWorkPayload,
} from '@/features/request-management/request-write-types'
import type {
  RequestClientIdentity,
  RequestContact,
  RequestProductLine,
  RequestWorkPanel,
} from '@/features/request-management/types'

/**
 * The offer rows a panel-backed form OPENS on: the persisted ones, or ONE
 * pristine row when the request carries none (user directive 2026-09-09,
 * extending to the edit surfaces the seed the create form has had since
 * 2026-09-01). Pressing "Aggiungi riga" before the first row was pure
 * friction; an offer-less request stays saveable untouched, since
 * `toLineInputs` drops a pristine row on the way to the wire.
 *
 * `commissions` are omitted like everywhere else in this module: the endpoint
 * prohibits the block and the server preserves what the Offerte form set up.
 */
export function openingOfferLines(lines: QuoteLine[]): QuoteLineFormValues[] {
  const rows = linesToFormValues(lines, false)

  return rows.length > 0 ? rows : [EMPTY_LINE_ROW]
}

/**
 * The panel's loaded classification rows in the form's own row shape (spec
 * 0132) — the form defaults, the schema's baseline and the payload's own
 * comparison all go through this one mapper. `root_category_id` starts
 * `null`: the shared `ProductLinesField` resolves it at render time from the
 * cached category tree, nothing to precompute here.
 */
export function toProductLineRows(lines: RequestProductLine[]): ProductLineRow[] {
  return lines.map((line) => ({
    root_category_id: null,
    product_category_id: line.product_category.id,
  }))
}

/**
 * True when the classification rows differ from the panel's loaded ones (user
 * directive 2026-07-31). Compared as an unordered SET of categories —
 * `root_category_id` is UI-only state, never part of the domain identity
 * (spec 0132 D-3) — a row's position carries no meaning, server-side either
 * (the category is what is unique). Exported for the same reason as the two
 * above — the schema validates the collection only when it is going to be
 * sent.
 */
export function productLinesChanged(current: ProductLineRow[], original: ProductLineRow[]): boolean {
  const keys = (rows: ProductLineRow[]) => rows.map((row) => `${row.product_category_id}`).sort()

  return clientBlockChanged(keys(current), keys(original))
}

/**
 * True when at least one applicable attribute's value differs from the
 * request's loaded one. `attribute_values` merges server-side per code, but
 * the panel has no per-code sparse diff to compute — only whether the map as
 * a whole needs resending. Exported for the same reason as the collections
 * above: the schema validates the map only when it is going to be sent.
 *
 * `original` MUST already be seeded (`seedAttributeValues`), or a request
 * with no boolean stored reports itself as modified on load.
 */
export function attributeValuesChanged(
  current: Record<string, CustomFieldValue>,
  original: Record<string, unknown>,
  codes: string[],
): boolean {
  return codes.some(
    (code) => !isEqualCustomFieldValue(current[code] ?? null, (original[code] as CustomFieldValue) ?? null),
  )
}

/**
 * The mappers below take the STRUCTURAL minimum both sides share — the
 * buffered draft (`ContactDraft`/`AddressDraft`) and the panel's loaded
 * projection (`RequestContact`/`Address`) — so current and original map
 * through the exact same function and stay comparable.
 */
type ClientContactSource = Pick<ContactDraft, 'type' | 'value' | 'label' | 'is_primary'> & { id?: number }

type ClientAddressSource = Pick<
  AddressDraft,
  'line1' | 'line2' | 'postal_code' | 'city_id' | 'province_id' | 'state_id' | 'country_id'
> & { id?: number }

/**
 * The card identity, in both directions: the buffered draft and the panel's
 * loaded projection share these keys exactly, so current and original map
 * through this same function and stay comparable.
 */
type ClientIdentitySource = Omit<PersonalDataDraft, 'id' | 'contacts' | 'addresses'>

/** The wire shape of the client's identity (full replace of the card fields). */
function toClientIdentityPayload(source: ClientIdentitySource): RequestClientIdentityPayload {
  return {
    type: source.type,
    first_name: source.first_name,
    last_name: source.last_name,
    company_name: source.company_name,
    tax_code: source.tax_code,
    vat_number: source.vat_number,
    sdi_code: source.sdi_code,
    birth_date: source.birth_date,
    birth_city_id: source.birth_city_id,
    residence_city_id: source.residence_city_id,
    // Same normalization the draft applies (a company carries no gender), so
    // both sides of the comparison agree.
    gender: source.type === 'company' ? null : source.gender,
  }
}

/** The wire row of one buffered client contact (`id` present = update). */
function toClientContactPayload(draft: ClientContactSource): RequestClientContactPayload {
  return {
    ...(draft.id !== undefined ? { id: draft.id } : {}),
    type: draft.type,
    value: draft.value,
    label: draft.label,
    is_primary: draft.is_primary,
  }
}

/** The wire row of the single buffered client address (`id` present = update). */
function toClientAddressPayload(draft: ClientAddressSource): RequestClientAddressPayload {
  return {
    ...(draft.id !== undefined ? { id: draft.id } : {}),
    line1: draft.line1,
    line2: draft.line2,
    postal_code: draft.postal_code,
    city_id: draft.city_id,
    province_id: draft.province_id,
    state_id: draft.state_id,
    country_id: draft.country_id,
  }
}

/**
 * True when the buffered client block differs from what the panel loaded.
 * Compared on the WIRE shape, so a purely client-side difference (the `_key`
 * of a re-seeded draft) never counts as a change.
 */
function clientBlockChanged(current: unknown, original: unknown): boolean {
  return JSON.stringify(current) !== JSON.stringify(original)
}

/**
 * The three predicates below decide whether a buffered client block is going
 * to be sent. Exported for the SAME reason as the two above: the schema
 * validates a block only when it travels, since an untouched one is never
 * validated server-side either (`ValidatesRequestClientProfile` only sees
 * what the PATCH carries).
 */
export function clientIdentityChanged(
  current: PersonalDataDraft | null,
  original: RequestClientIdentity | null,
): boolean {
  // No card on either side: there is no identity to replace, so nothing is sent.
  if (!current || !original) {
    return false
  }

  return clientBlockChanged(toClientIdentityPayload(current), toClientIdentityPayload(original))
}

export function clientContactsChanged(current: ContactDraft[], original: RequestContact[]): boolean {
  return clientBlockChanged(current.map(toClientContactPayload), original.map(toClientContactPayload))
}

export function clientAddressChanged(current: AddressDraft[], original: Address | null): boolean {
  const address = current[0]

  // No row buffered: clearing the inline fields leaves the persisted address
  // untouched, so nothing travels (mirrors the payload builder below).
  if (!address) {
    return false
  }

  return clientBlockChanged(
    toClientAddressPayload(address),
    original ? toClientAddressPayload(original) : null,
  )
}

/**
 * Builds the sparse PATCH payload (AC-062): each key is included only when it
 * actually changed from the loaded `panel`.
 */
export function buildRequestWorkPayload(
  values: RequestWorkFormValues,
  panel: RequestWorkPanel,
): UpdateRequestWorkPayload {
  // "Previsione commerciale" (spec 0313): each key only when it changed.
  const payload: UpdateRequestWorkPayload = buildForecastPayload(values, panel)

  if (values.next_callback_at !== (panel.next_callback_at ?? null)) {
    payload.next_callback_at = values.next_callback_at
  }

  // "Note generali" (direttiva utente 2026-09-09): trimmed on both sides so
  // stray whitespace is not a change, and sent as `null` once emptied — the
  // endpoint clears the column on null, and '' would persist an empty string
  // where every other channel stores nothing.
  const generalNotes = values.general_notes.trim()
  if (generalNotes !== (panel.general_notes ?? '').trim()) {
    payload.general_notes = generalNotes === '' ? null : generalNotes
  }

  // The client select (decisione utente 2026-11-09). A different client
  // leaves the buffered blocks behind: they hold the data of the one being
  // left, and the server refuses them next to a change of client.
  const registryChanged = values.registry_id !== null && values.registry_id !== (panel.registry?.id ?? null)
  if (registryChanged && values.registry_id !== null) {
    payload.registry_id = values.registry_id
  }

  // Sent only when the client actually has a card: without one there is no
  // identity to replace and the server has nothing to resolve the write on.
  if (!registryChanged && values.client_identity && clientIdentityChanged(values.client_identity, panel.client_identity)) {
    payload.client_identity = toClientIdentityPayload(values.client_identity)
  }

  if (!registryChanged && clientContactsChanged(values.client_contacts, panel.client_contacts.items)) {
    payload.client_contacts = values.client_contacts.map(toClientContactPayload)
  }

  // The client's referents (user request 2026-11-30): the list order elects the principale.
  const referentIds = panel.client_referents.map((referent) => referent.id)
  if (!registryChanged && values.client_referent_ids.join() !== referentIds.join()) {
    payload.client_referent_ids = values.client_referent_ids
  }

  // "Funzione aziendale" + "categoria prodotto" (user directive 2026-07-31):
  // an authoritative-replace idiom, sent only when the pairs changed. Every
  // row is complete by then — the schema refuses the submit otherwise.
  if (productLinesChanged(values.product_lines, toProductLineRows(panel.product_lines))) {
    payload.product_lines = toProductLinesPayload(values.product_lines)
  }

  // "Linee dell'offerta" (user directive 2026-08-07): same authoritative-
  // replace idiom, diffed exactly as the Offerte form diffs its own tab
  // (shared `toLineInputs`/`sameLines`) — an included key is a full replace,
  // so an untouched collection must stay omitted or it would rewrite the rows
  // (and, through QuoteService, everything derived from them).
  const offerLines = toLineInputs(values.offer_lines)
  if (!sameLines(offerLines, originalLineInputs(panel.offer_lines, false))) {
    payload.offer_lines = offerLines
  }

  // Spec 0059 D-3: same authoritative-replace idiom as the collections above,
  // diffed as an unordered SET of reward-type ids.
  const currentRewardTypeIds = values.rewards.map((reward) => reward.reward_type_id).sort((a, b) => a - b)
  const originalRewardTypeIds = (panel.rewards ?? []).map((reward) => reward.reward_type.id).sort((a, b) => a - b)
  if (clientBlockChanged(currentRewardTypeIds, originalRewardTypeIds)) {
    payload.rewards = values.rewards
  }

  // "Informazioni aggiuntive" (user directive 2026-08-07): the map travels
  // whole, only when something in it changed, narrowed to the LIVE codes. The
  // form keeps the keys it was mounted with, while a background refetch can
  // bring a panel whose category no longer has some of those fields in
  // Offerta: sending them back would fail the whole save with a 422.
  const attributeCodes = panel.applicable_attributes.map((attribute) => attribute.code)
  const originalAttributeValues = seedAttributeValues(panel.applicable_attributes, panel.attribute_values)
  if (attributeValuesChanged(values.attribute_values, originalAttributeValues, attributeCodes)) {
    payload.attribute_values = pickAttributeValues(values.attribute_values, attributeCodes)
  }

  // "Stato di lavorazione" (user directive 2026-08-07): sent only on a real
  // advance — resending the current row is not one (spec 0083 AC-026), and
  // the note rides along ONLY with the transition that demands it.
  if (
    values.quote_workflow_status_id !== null &&
    values.quote_workflow_status_id !== panel.quote_workflow_status_id
  ) {
    payload.quote_workflow_status_id = values.quote_workflow_status_id

    if ((values.note ?? '').trim() !== '') {
      payload.note = values.note as string
    }
  }

  // Attribution (user directive 2026-07-22): each id is sent on its own, only
  // when it changed — the endpoint is sparse per key, so an untouched picker
  // never reaches the server.
  if (values.source_id !== panel.source_id) {
    payload.source_id = values.source_id
  }

  if (values.reporter_id !== panel.reporter_id) {
    payload.reporter_id = values.reporter_id
  }

  if (values.commercial_id !== panel.commercial_id) {
    payload.commercial_id = values.commercial_id
  }

  if (values.commercial_partner_id !== panel.commercial_partner_id) {
    payload.commercial_partner_id = values.commercial_partner_id
  }

  // Spec 0097 rev-2 D-9: one more sparse attribution key, diffed on its own —
  // it shares nothing with the operator slot below (AC-014).
  if (values.supervisor_id !== panel.supervisor_id) {
    payload.supervisor_id = values.supervisor_id
  }

  // Spec 0097 D-1: the team travels as ONE authoritative positional array, and
  // only when that array actually changed from the loaded pivot. Compared
  // POSITIONALLY (`sameManagerSlots`): an empty slot between two filled ones is
  // information — G.A. 3 with no G.A. 2 is not the same team as the two of them
  // packed together — so a set comparison would silently drop a real edit.
  if (!sameManagerSlots(values.manager_slots, managerSlotsFromRefs(panel.managers ?? []))) {
    payload.manager_slots = values.manager_slots
  }

  if (values.operational_site_id !== panel.operational_site_id) {
    payload.operational_site_id = values.operational_site_id
  }

  // Sent only when a row exists: clearing every field of the inline address
  // leaves the persisted one untouched — this panel has no delete affordance
  // for it, and the write path never deletes an address.
  const address = values.client_address[0]
  if (!registryChanged && address && clientAddressChanged(values.client_address, panel.client_address)) {
    payload.client_address = toClientAddressPayload(address)
  }

  return payload
}
