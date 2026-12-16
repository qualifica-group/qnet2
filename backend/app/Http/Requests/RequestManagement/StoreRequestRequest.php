<?php

declare(strict_types=1);

namespace App\Http\Requests\RequestManagement;

use App\DataObjects\Quotes\QuoteLineData;
use App\DataObjects\RequestManagement\CreateRequestData;
use App\DataObjects\Users\ProfileData;
use App\Enums\CategoryUsageArea;
use App\Http\Requests\Concerns\ValidatesClientIdentityUniqueness;
use App\Http\Requests\Concerns\ValidatesManagerSlots;
use App\Http\Requests\Concerns\ValidatesProductLines;
use App\Http\Requests\Concerns\ValidatesQuoteLines;
use App\Http\Requests\Concerns\ValidatesRequestClientProfile;
use App\Http\Requests\Concerns\ValidatesRequiredPhoneContact;
use App\Http\Requests\Concerns\ValidatesRewards;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * POST /api/request-management (spec 0057): creates the Opportunity behind
 * a "Gestione Richieste" row (the record IS an Opportunity, D-1). The client
 * anagraphic block is EXACTLY one of two mutually-exclusive branches (D-2):
 * `registry_id` (an existing Registry, untouched) or `client_identity` (+
 * optional `client_contacts`/`client_address`), which creates a brand-new
 * Registry+PersonalData. `product_lines` reuses ValidatesProductLines
 * VERBATIM (D-3, same rules as the opportunities form). That new Registry goes
 * through the SAME identity gate the anagrafica form applies
 * (ValidatesClientIdentityUniqueness, user directive 2026-09-09): a CF, a
 * P.IVA or a phone number already held inside the namespace is refused, so the
 * operator picks the existing anagrafica instead of forking it.
 *
 * Authorization is intentionally NOT handled here (it stays in the
 * controller, mirroring every other action of this module —
 * `request-management.create`). This request deliberately does NOT compose
 * EnforcesFieldPermissions: creation is gated WHOLESALE by
 * `request-management.create`, which is what authorizes setting a request's
 * INITIAL attribution — `source_id` (Fonte), `reporter_id` (Segnalatore) and
 * the `rewards` block (buono, beneficiary = reporter). The one exception is
 * `manager_slots` (spec 0097, D-1/D-2: the whole team, replacing the lone
 * `operator_id` picker this form used to carry), a supervisory act that needs
 * `request-management.assignOperator` ON TOP: the controller rejects a
 * payload filling any slot from an actor without it. The per-field readonly
 * matrix (RequestManagementAuthorization::fields()) governs who may LATER edit
 * those fields on an existing record through the work panel's PATCH, a
 * distinct lifecycle concern; enforcing it here would need a persisted model
 * that does not exist yet at create time.
 */
class StoreRequestRequest extends FormRequest
{
    use ValidatesClientIdentityUniqueness;
    use ValidatesManagerSlots;
    use ValidatesProductLines;
    use ValidatesQuoteLines;
    use ValidatesRequestClientProfile;
    use ValidatesRequiredPhoneContact;
    use ValidatesRewards;

    public function authorize(): bool
    {
        // Authorization handled in the controller (request-management.create).
        return true;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        // D-2's XOR resolved once here (not via requiredIf/prohibitedIf
        // closures composed with `sometimes`): `sometimes` skips a rule
        // entirely for an ABSENT key, which would silently let
        // registry_id's own requiredIf never fire when neither branch is
        // submitted — `required`/`prohibited` are implicit rules that always
        // evaluate presence, so the plain conditional below is both simpler
        // and correct.
        $hasIdentity = $this->filled('client_identity');

        $rules = array_merge(
            [
                // Both halves of the XOR live on this single field, so
                // either branch's violation reports on it (AC-004/AC-005).
                'registry_id' => [
                    $hasIdentity ? 'prohibited' : 'required',
                    'nullable', 'integer', Rule::exists('registries', 'id'),
                ],
                // Initial attribution, independent of the anagrafica XOR.
                // Fonte is MANDATORY (user directive 2026-07-29): a request
                // always knows where it came from. Segnalatore stays optional
                // and nullable — absent/null leaves that slot empty, the same
                // semantics the opportunities create payload carries.
                'source_id' => ['required', 'integer', Rule::exists('sources', 'id')],
                'reporter_id' => ['sometimes', 'nullable', 'integer', Rule::exists('referents', 'id')],
                // "Commerciale" (spec 0357): optional, same shape and
                // semantics as the Segnalatore it sits next to.
                'commercial_id' => ['sometimes', 'nullable', 'integer', Rule::exists('referents', 'id')],
                // "Partner commerciale" (spec 0417): twin of the Commerciale.
                'commercial_partner_id' => ['sometimes', 'nullable', 'integer', Rule::exists('referents', 'id')],
                // "Supervisore" (spec 0097, D-9, user directive 2026-09-02):
                // the created Offerta's commission recipient, same rule as
                // the PATCH channel. Optional: an ABSENT key leaves the
                // creation exactly as it was — the Offerta inherits the
                // value through QuoteService's snapshot defaults, this form
                // applies no default of its own.
                'supervisor_id' => ['sometimes', 'nullable', 'integer', Rule::exists('users', 'id')],
                // Sede operativa (spec 0056, user directive 2026-07-31): the
                // field that scopes the operator list, so the create form
                // carries it exactly like the work panel. Plain optional FK —
                // no extra ability on top (the per-field matrix governs the
                // LATER edit through PATCH, see the class doc).
                'operational_site_id' => ['sometimes', 'nullable', 'integer', Rule::exists('operational_sites', 'id')],
                // The operative fields the work panel already edits, made
                // available at creation too (user directive 2026-07-31: "la
                // create il piu' simile possibile al pannello"). All OPTIONAL —
                // a request can still be opened knowing nothing but its
                // anagrafica and its product lines. Spec 0083, D-2: the
                // working-status pair (the former workflow-status override
                // field and its accompanying `note`) is GONE — the
                // Opportunity resolves no working state of its own any more.
                'next_callback_at' => ['sometimes', 'nullable', 'date'],
                'general_notes' => ['sometimes', 'nullable', 'string', 'max:5000'],
                // "Previsione commerciale" (spec 0313, D-2): the created
                // Opportunity's forecast trio, StoreOpportunityRequest's rules.
                'estimated_value' => ['sometimes', 'nullable', 'numeric', 'min:0', 'max:9999999999999.99'],
                'expected_close_date' => ['sometimes', 'nullable', 'date'],
                'success_probability' => ['sometimes', 'nullable', 'integer', 'between:0,100'],
                // "Informazioni aggiuntive" (user directive 2026-08-07):
                // shallow here on purpose. The per-code applicability/type/
                // required validation runs in RequestCreationService against
                // the applicable set the INSERTED product lines produce — the
                // only place that can resolve it (it does not exist before the
                // insert), and the same single place the PATCH channel uses.
                'attribute_values' => ['sometimes', 'array'],
            ],
            // "Linee dell'offerta" (user directive 2026-08-07): the Offerta
            // this creation also produces can already carry its REVENUE rows.
            // OPTIONAL — spec 0086 AC-028's "born with no offer line" stays
            // the default, it is no longer the only possibility. The rows go
            // to QuoteService::create() untouched, which is what covers the
            // opportunity's product lines with them (D-7).
            $this->offerLinesOnlyRules(),
            // The Offerta's team (spec 0097, D-1/D-2): the same ordered,
            // gap-aware shape the work panel and the Offerte form take,
            // replacing the single "Operatore" picker. Optional here — an
            // absent key (or an empty OPERATOR slot) means "the creating
            // actor works it", the default RequestCreationService applies.
            // Filling any slot additionally requires
            // `request-management.assignOperator` (controller, see above).
            $this->managerSlotsRules(),
            $this->clientProfileRules(),
            $this->productLinesRules(required: true, area: CategoryUsageArea::Requests),
            // Spec 0059: reward assignments for the reporter. Same shape/rules
            // as the opportunities create payload; the D-3 "rewards need a
            // reporter" invariant runs in withValidator() against THIS request.
            $this->rewardsRules(),
        );

        // D-2: "i blocchi client_* sono rifiutati" when an existing registry
        // is chosen — appended (not replacing) clientProfileRules()' own base
        // shape rules for the two.
        $rules['client_contacts'][] = Rule::prohibitedIf(fn (): bool => $this->filled('registry_id'));
        $rules['client_address'][] = Rule::prohibitedIf(fn (): bool => $this->filled('registry_id'));
        // The new client's referents (support request 2026-12-16): the same
        // `referent_ids` the anagrafica form links, so a number the company
        // shares with its own contact person is free for it (see
        // ValidatesClientIdentityUniqueness::phoneSharingOwners). New-client
        // branch only, like the other client_* blocks (D-2).
        $rules['client_referent_ids'] = [
            'sometimes', 'array',
            Rule::prohibitedIf(fn (): bool => $this->filled('registry_id')),
        ];
        $rules['client_referent_ids.*'] = ['integer', 'distinct', Rule::exists('referents', 'id')];

        // The new-client branch creates a real Anagrafica, so it carries the
        // same identity gate that form carries (user directive 2026-09-09):
        // CF/P.IVA here, the phone rows in withValidator().
        return $this->withClientIdentityUniquenessRules($rules);
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $this->validateClientProfile($validator);
            // The new client must be reachable by phone, like any anagrafica
            // created from its own form (user directive 2026-09-15). An
            // existing registry is untouched (D-2), so nothing to require.
            if ($this->filled('client_identity')) {
                $this->validateRequiredPhoneContact($validator);
            }
            $this->validateClientIdentityUniqueness($validator);
            $this->validateProductLines($validator);
            $this->validateManagerSlots($validator);
            // null opportunity: on create there is nothing persisted, so only
            // the "non-empty rewards require a submitted reporter_id" half of
            // the D-3 guard can fire here (the "cannot clear a reporter that
            // still has rewards" half needs an existing record).
            $this->validateRewards($validator, null);
        });
    }

    protected function authorizationResource(): string
    {
        return 'request-management';
    }

    /**
     * The validated payload as a typed DTO (no magic array crosses into the
     * Service).
     */
    public function toData(): CreateRequestData
    {
        /** @var array<string, mixed> $validated */
        $validated = $this->validated();

        return new CreateRequestData(
            registryId: isset($validated['registry_id']) ? (int) $validated['registry_id'] : null,
            clientProfile: $this->buildClientProfile(),
            clientReferentIds: array_key_exists('client_referent_ids', $validated)
                ? array_values(array_map('intval', (array) $validated['client_referent_ids']))
                : null,
            productLines: self::normalizeProductLines((array) $validated['product_lines']),
            sourceId: isset($validated['source_id']) ? (int) $validated['source_id'] : null,
            reporterId: isset($validated['reporter_id']) ? (int) $validated['reporter_id'] : null,
            commercialId: isset($validated['commercial_id']) ? (int) $validated['commercial_id'] : null,
            commercialPartnerId: isset($validated['commercial_partner_id']) ? (int) $validated['commercial_partner_id'] : null,
            supervisorId: isset($validated['supervisor_id']) ? (int) $validated['supervisor_id'] : null,
            supervisorIdSubmitted: array_key_exists('supervisor_id', $validated),
            rewards: array_key_exists('rewards', $validated) ? self::normalizeRewardTypeIds((array) $validated['rewards']) : null,
            managerSlots: array_key_exists('manager_slots', $validated)
                ? array_map(
                    static fn (mixed $userId): ?int => $userId === null ? null : (int) $userId,
                    array_values((array) $validated['manager_slots']),
                )
                : null,
            operationalSiteId: isset($validated['operational_site_id']) ? (int) $validated['operational_site_id'] : null,
            nextCallbackAt: $validated['next_callback_at'] ?? null,
            generalNotes: $validated['general_notes'] ?? null,
            estimatedValue: isset($validated['estimated_value']) ? (float) $validated['estimated_value'] : null,
            expectedCloseDate: $validated['expected_close_date'] ?? null,
            successProbability: isset($validated['success_probability']) ? (int) $validated['success_probability'] : null,
            attributeValues: array_key_exists('attribute_values', $validated)
                ? (array) $validated['attribute_values']
                : null,
            offerLines: array_key_exists('offer_lines', $validated)
                ? array_map(
                    static fn (array $row): QuoteLineData => QuoteLineData::fromValidated($row),
                    (array) $validated['offer_lines'],
                )
                : null,
        );
    }

    /**
     * D-2: null on the `registry_id` branch (nothing to write); assembled
     * from the trait's typed payload otherwise. `client_address` is a SINGLE
     * row (this panel's own narrower shape, ValidatesRequestClientProfile),
     * wrapped into ProfileData's array-of-addresses convention.
     */
    private function buildClientProfile(): ?ProfileData
    {
        $payload = $this->clientProfilePayload();

        if (! isset($payload['client_identity'])) {
            return null;
        }

        return new ProfileData(
            card: $payload['client_identity'],
            contacts: $payload['client_contacts'] ?? null,
            addresses: isset($payload['client_address']) ? [$payload['client_address']] : null,
        );
    }

    /**
     * The submitted `{reward_type_id}` rows reduced to a deduplicated id list
     * — the shape CreateOpportunityData/RewardAssignmentWriter consume (the
     * beneficiary is derived from the Opportunity's reporter, never here).
     *
     * @param  array<int, array<string, mixed>>  $rows
     * @return array<int, int>
     */
    private static function normalizeRewardTypeIds(array $rows): array
    {
        return array_values(array_unique(array_map(
            static fn (array $row): int => (int) $row['reward_type_id'],
            $rows,
        )));
    }

    /**
     * Spec 0132, D-3: a row carries only `product_category_id` — the
     * business function is DERIVED downstream (ProductLineWriter), never
     * read from the payload even if a client still sends it.
     *
     * @param  array<int, array<string, mixed>>  $rows
     * @return array<int, array{product_category_id: int}>
     */
    private static function normalizeProductLines(array $rows): array
    {
        return array_map(
            static fn (array $row): array => [
                'product_category_id' => (int) $row['product_category_id'],
            ],
            $rows,
        );
    }
}
