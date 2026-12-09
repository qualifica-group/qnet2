<?php

declare(strict_types=1);

namespace App\Http\Requests\RequestManagement;

use App\Authorization\AuthorizationRegistry;
use App\Enums\CategoryUsageArea;
use App\Enums\WorkflowStatusGroup;
use App\Http\Requests\Concerns\EnforcesFieldPermissions;
use App\Http\Requests\Concerns\ValidatesManagerSlots;
use App\Http\Requests\Concerns\ValidatesProductLines;
use App\Http\Requests\Concerns\ValidatesQuoteLines;
use App\Http\Requests\Concerns\ValidatesQuoteWorkflowStatus;
use App\Http\Requests\Concerns\ValidatesRequestClientProfile;
use App\Http\Requests\Concerns\ValidatesRewards;
use App\Models\Opportunity;
use App\Models\Quote;
use App\Models\QuoteWorkflowStatus;
use App\Models\User;
use App\RequestManagement\RequestModule;
use App\Services\RequestManagement\RequestWorkflowStatusWriter;
use App\Support\ManagerPositions;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * PATCH /api/request-management/{quote} (spec 0049 data_contract, migrated
 * onto the Quote by spec 0086, D-2): sparse payload, only the submitted keys
 * are ever touched.
 *
 * User directive 2026-08-07: the panel writes two more blocks, both the
 * Offerta's own — `attribute_values` ("Informazioni aggiuntive") and the
 * `quote_workflow_status_id`/`note` pair ("Stato di lavorazione"). The pair
 * is the SAME one the quotes endpoints take, validated by the same shared
 * ValidatesQuoteWorkflowStatus: what spec 0083 D-2 removed was the
 * OPPORTUNITY's working state, which no longer exists — this one belongs to
 * the Offerta the request now IS (spec 0086).
 *
 * `authorize()` is a pass-through: the resource authorization
 * (`request-management.update`) AND the D-3 supervisor-scoping guard
 * (RequestManagementScope) both need the resolved {quote} route parameter,
 * so they run in the controller (mirrors OpportunityController's own
 * thin-controller pattern), not here.
 *
 * `product_lines` (user directive 2026-07-31: funzione aziendale + categoria
 * prodotto editable by the commercials from the panel, not only at creation)
 * reuses ValidatesProductLines VERBATIM, the same rules the create form and
 * the opportunities form already share — `sometimes` (absent = untouched)
 * with `min:1`, so the collection can be replaced but never cleared. It
 * still writes through to the Quote's Opportunity (D-2).
 *
 * Spec 0086, AC-022: `products_of_interest` is NO LONGER accepted by this
 * endpoint. Its replacement, `offer_lines`, is instead WRITABLE since the
 * user directive 2026-08-07 ("un componente dove si inseriscono le linee
 * dell'offerta"): the rows are the Offerta's own REVENUE lines, validated by
 * the SAME ValidatesQuoteLines the quotes endpoints use (offer tab only,
 * `commissions` prohibited — that block stays the Offerte form's competence)
 * and written through QuoteService, so coverage (D-7), aggregates (D-9),
 * the derived opportunity name (spec 0077) and the workflow re-resolution
 * (spec 0083) can never diverge between the two channels.
 *
 * `client_contacts`/`client_address` (spec 0049 amendment) come from
 * ValidatesRequestClientProfile: the client anagraphic block the panel edits
 * inline, written on the Registry's PersonalData card via the Quote's
 * Opportunity. Same sparse rule as every other key — absent means untouched.
 *
 * `rewards` (spec 0059, AC-023; D-4) reuses ValidatesRewards verbatim:
 * identical shape/semantics/error codes to the opportunities payload — the
 * two D-3 cross-field guards (non-empty `rewards` needs a reporter;
 * `reporter_id` cannot clear while rewards exist) are checked against THIS
 * route's persisted Quote, now the reward origin (D-4/D-12).
 */
class UpdateRequestRequest extends FormRequest
{
    use EnforcesFieldPermissions, ValidatesManagerSlots, ValidatesProductLines, ValidatesQuoteLines, ValidatesQuoteWorkflowStatus, ValidatesRequestClientProfile, ValidatesRewards {
        EnforcesFieldPermissions::currentFieldValue as private traitCurrentFieldValue;
    }

    /** The team field's wire key, gated by the field-permission matrix (spec 0097, D-3). */
    private const string MANAGER_SLOTS_FIELD = 'manager_slots';

    /**
     * The catalogued fields that still live on the parent Opportunity (spec
     * 0086, D-2): the classification rows, the "Note generali" free text
     * (direttiva utente 2026-09-09) and the forecast trio (spec 0313, D-3).
     * All are read through `quote.opportunity` by currentFieldValue().
     */
    private const array OPPORTUNITY_FIELDS = [
        'registry_id',
        'product_lines',
        'general_notes',
        'estimated_value',
        'expected_close_date',
        'success_probability',
    ];

    /**
     * The "the persisted team is NOT what was submitted" marker
     * currentManagerSlots() reports through: a plain string, so no submitted
     * `manager_slots` payload (an array, possibly empty) can compare equal to
     * it once EnforcesFieldPermissions normalizes both sides.
     */
    private const string MANAGER_SLOTS_CHANGED = 'manager_slots:changed';

    /**
     * The blocks that write on the CURRENT client's card: alongside a change
     * of client they would land on the record being left.
     */
    private const array CLIENT_BLOCK_FIELDS = ['client_identity', 'client_contacts', 'client_address', 'client_referent_ids'];

    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $rules = [
            // The client select (decisione utente 2026-11-09). Sparse, never
            // clearable: a request always has a client. Whether this record
            // may change it is RequestRegistryWriter's own check.
            'registry_id' => ['sometimes', 'required', 'integer', Rule::exists('registries', 'id')],
            'next_callback_at' => ['sometimes', 'nullable', 'date'],
            // Attribution (user directive 2026-07-22): "Fonte" (Opportunity),
            // "Segnalatore" and the GA2 "Operatore" (Quote, D-2). Sparse like
            // every other key — absent means untouched, `null` clears the
            // value. Fonte is the exception: MANDATORY (user directive
            // 2026-07-29), so it is sparse but never clearable to `null`.
            'source_id' => ['sometimes', 'required', 'integer', 'exists:sources,id'],
            'reporter_id' => ['sometimes', 'nullable', 'integer', 'exists:referents,id'],
            // "Commerciale" (spec 0357): the Offerta's own commercial
            // Referent, sparse like the Segnalatore above.
            'commercial_id' => ['sometimes', 'nullable', 'integer', 'exists:referents,id'],
            // "Partner commerciale" (spec 0417): twin of the Commerciale above.
            'commercial_partner_id' => ['sometimes', 'nullable', 'integer', 'exists:referents,id'],
            // "Supervisore" (spec 0097, D-9): the Offerta's commission
            // recipient, back on this channel by user directive 2026-09-02
            // with the SAME rule UpdateQuoteRequest declares for it — one
            // field, one shape, two forms. It is an internal User (unlike
            // the Segnalatore above, a Referent) and it is an independent
            // scalar: it drives no pivot and no assignment (AC-014).
            'supervisor_id' => ['sometimes', 'nullable', 'integer', Rule::exists('users', 'id')],
            // Spec 0056: the Sede operativa, same attribution block, same
            // sparse rule — absent means untouched, `null` clears it.
            'operational_site_id' => ['sometimes', 'nullable', 'integer', 'exists:operational_sites,id'],
            // "Informazioni aggiuntive" (user directive 2026-08-07): shallow
            // here on purpose. The deep per-code validation (applicability/
            // type/required) runs in QuoteAttributeValueWriter against the
            // applicable set THIS module resolves (RequestAttributeResolver,
            // D-1) — the single place that also merges the map, and the only
            // one that knows the set AFTER a `product_lines` replace in the
            // same payload. Its ValidationException surfaces as the same 422
            // shape, keyed `attribute_values.<code>`.
            'attribute_values' => ['sometimes', 'array'],
            // "Stato di lavorazione" (user directive 2026-08-07): the same
            // pair the quotes endpoints take (spec 0083, T-04). Sparse, and
            // `null` is not a clear — an Offerta always carries a working
            // state. `note` is demanded only by a `requires_note` destination,
            // enforced by QuoteWorkflowStatusWriter (AC-023).
            'quote_workflow_status_id' => ['sometimes', 'nullable', 'integer', Rule::exists('quote_workflow_statuses', 'id')],
            'note' => ['sometimes', 'nullable', 'string', 'max:5000'],
            // "Note generali" (direttiva utente 2026-09-09): the Opportunity's
            // free text, writable from the panel that used to only display it.
            // Byte-for-byte the rule UpdateOpportunityRequest declares for the
            // same column — one field, one shape, two forms. Sparse like every
            // key here, and `null` DOES clear it (an empty note is a legitimate
            // state, unlike `source_id` above).
            'general_notes' => ['sometimes', 'nullable', 'string', 'max:5000'],
            // "Previsione commerciale" (spec 0313, D-2): the Opportunity's
            // forecast trio, byte-for-byte UpdateOpportunityRequest's rules.
            'estimated_value' => ['sometimes', 'nullable', 'numeric', 'min:0', 'max:9999999999999.99'],
            'expected_close_date' => ['sometimes', 'nullable', 'date'],
            'success_probability' => ['sometimes', 'nullable', 'integer', 'between:0,100'],
            // "Linee dell'offerta" (user directive 2026-08-07): the REVENUE
            // rows, full-replace when submitted (D-8) and untouched when the
            // key is absent — the same convention the quotes PATCH follows.
            ...$this->offerLinesOnlyRules(),
            ...$this->rewardsRules(),
            ...$this->clientProfileRules(),
            // The client's "Referenti" (user request 2026-11-30): authoritative
            // like the Registries form's `referent_ids`, an empty list unlinks all.
            'client_referent_ids' => ['sometimes', 'array'],
            'client_referent_ids.*' => ['integer', 'distinct', Rule::exists('referents', 'id')],
            // Funzione aziendale + categoria prodotto (user directive
            // 2026-07-31): `required: false` = sparse, but `min:1` still bars
            // a clear-to-empty, exactly like the opportunities PATCH.
            ...$this->productLinesRules(required: false, area: CategoryUsageArea::Requests),
            // Spec 0097, D-1/D-3: the panel's attribution block writes the
            // Offerta's WHOLE team, with the same ordered, gap-aware shape
            // and the same shared trait the quotes endpoints use — the lone
            // `operator_id` picker this endpoint used to take is GONE from
            // the rules (the bulk assign and the transfer write that slot
            // through RequestOperatorWriter, never through this FormRequest).
            ...$this->managerSlotsRules(),
            // …and that removal is declared, not silent (lead decision
            // 2026-09-02). The two keys address the SAME pivot from two
            // vocabularies — the whole team vs its OPERATOR slot alone — so a
            // payload carrying both would have two writers racing on one
            // collection, and one carrying `operator_id` ALONE would be
            // validated, stripped by the controller and answered 200 with
            // nothing written. That silent 200 is exactly the failure spec
            // 0086 mt06 already paid for in production, so the key is
            // REJECTED here rather than ignored: `prohibited` covers both
            // shapes at once (AC-008), which is why `manager_slots` carries
            // no `prohibits:operator_id` of its own — one rule, one truth.
            //
            // KNOWN LIMIT: Laravel's `prohibited` is `! required`, so it
            // passes on an EMPTY value — a stale client sending
            // `operator_id: null` still gets a 200 no-op. Left as is on
            // purpose: null asks for no write, so nothing is lost, and a
            // custom rule to catch it would cost more comprehension than the
            // case is worth.
            'operator_id' => ['prohibited'],
        ];

        foreach (self::CLIENT_BLOCK_FIELDS as $field) {
            $rules[$field][] = Rule::prohibitedIf(fn (): bool => $this->changesRegistry());
        }

        return $rules;
    }

    private function changesRegistry(): bool
    {
        /** @var Quote $quote */
        $quote = $this->route('quote');
        $quote->loadMissing('opportunity');

        return $this->filled('registry_id')
            && (int) $this->input('registry_id') !== (int) $quote->opportunity?->registry_id;
    }

    /**
     * $opportunity as this request is going to leave it: the fiscal gate has
     * to read the card of the client being picked, not of the one being left.
     */
    private function opportunityForFiscalCheck(Opportunity $opportunity): Opportunity
    {
        if (! $this->changesRegistry()) {
            return $opportunity;
        }

        $target = clone $opportunity;
        $target->registry_id = (int) $this->input('registry_id');
        $target->unsetRelation('registry');

        return $target;
    }

    /**
     * Spec 0130: resolved from the MATCHED route
     * (`RequestModule::fromRequest()`, never from client input), so
     * `EnforcesFieldPermissions::enforceFieldPermissions()` resolves
     * `AuthorizationRegistry::resolve('enrollee-management')` — and its base
     * `{resource}.update` ability check — for a PATCH under that module.
     */
    protected function authorizationResource(): string
    {
        return RequestModule::fromRequest($this)->value;
    }

    protected function authorizationModel(): ?Model
    {
        return $this->route('quote');
    }

    /**
     * EnforcesFieldPermissions' generic dot-path reader only understands
     * relations/attributes declared on $model directly (spec 0008). Two of
     * this endpoint's catalogued fields no longer live on the route-bound
     * Quote (spec 0086, D-2): `product_lines`, `general_notes` and the
     * forecast trio stayed Opportunity-level (read through the Quote's own `opportunity`
     * relation) — see OPPORTUNITY_FIELDS.
     * `next_callback_at` left that set with the user directive 2026-09-04 —
     * a real Quote column now, read by the generic reader, and so is
     * `source_id` since spec 0332.
     *
     * `manager_slots` (spec 0097) needs one for a different reason: it is a
     * WIRE shape, not an attribute — the persisted side is the `quote_user`
     * pivot, which the generic reader cannot reach (it looks for a
     * `managerSlots` relation and finds none, so it reads null and every
     * submission counts as a change, 422-ing an untouched block).
     * UpdateQuoteRequest gates the identical key with no override and thus
     * carries that coarser behaviour; it is out of this spec's scope, so the
     * divergence is deliberate and reported, not silently mirrored.
     */
    protected function currentFieldValue(?Model $model, string $field): mixed
    {
        if ($model instanceof Quote && $field === self::MANAGER_SLOTS_FIELD) {
            return $this->currentManagerSlots($model);
        }

        if ($model instanceof Quote && in_array($field, self::OPPORTUNITY_FIELDS, true)) {
            return $this->traitCurrentFieldValue($model->opportunity, $field);
        }

        return $this->traitCurrentFieldValue($model, $field);
    }

    /**
     * Answers the ONE question EnforcesFieldPermissions asks — "does the
     * submitted value differ from the persisted one?" — for `manager_slots`,
     * and answers it EXACTLY: the trait's own comparison normalizes lists
     * order-insensitively, which would read a pure slot permutation (a move
     * of the OPERATOR slot, i.e. a change of operator!) as a no-op and let it
     * through a locked field.
     *
     * So the two sides are compared here in the pivot vocabulary the write
     * path itself uses (ManagerPositions::syncMap(), userId => position):
     * equal means the write would be a literal no-op, and the SUBMITTED
     * value is handed back so the trait compares it with itself; different
     * means a genuine change, reported through a sentinel no array payload
     * can ever equal — including the empty array, which is a real change
     * (it clears the whole team) and must never compare equal to "nothing".
     */
    private function currentManagerSlots(Quote $quote): mixed
    {
        $submitted = $this->input(self::MANAGER_SLOTS_FIELD);

        $incoming = ManagerPositions::syncMap(is_array($submitted) ? array_values($submitted) : []);
        $persisted = $quote->managers()->get()
            ->mapWithKeys(static fn (User $manager): array => [
                (int) $manager->id => ['position' => (int) $manager->pivot->position],
            ])
            ->all();

        ksort($incoming);
        ksort($persisted);

        if ($incoming === $persisted) {
            return $submitted;
        }

        // Direttiva utente 2026-09-08: the append-only grant is expressed HERE,
        // in the same "did this actually change?" answer the gate consumes,
        // because the third state it introduces is not a different value of
        // `manager_slots` — it is a different SET OF CHANGES allowed on the
        // very field the matrix already locked. A pure append is reported as
        // "unchanged" so the locked field lets it through; anything else keeps
        // falling into the sentinel below and is rejected 422, unchanged.
        if ($this->mayOnlyAppendTeamMembers($quote) && $this->isPureTeamAppend($quote, $incoming, $persisted)) {
            return $submitted;
        }

        return self::MANAGER_SLOTS_CHANGED;
    }

    /**
     * Whether the actor holds the append-only grant on THIS record's team:
     * `{module}.appendTeamMember` AND a `manager_slots` the role matrix
     * still shows them. The visibility half matters — the grant reads
     * "vedere la squadra e potervi solo aggiungere", so a role that hid the
     * block entirely must not be able to append to it through a crafted
     * payload. Nothing is checked about `editable`: this method is only ever
     * reached from a gate that already skipped every editable field.
     */
    private function mayOnlyAppendTeamMembers(Quote $quote): bool
    {
        /** @var User $actor */
        $actor = $this->user();

        if (! $actor->can(RequestModule::fromRequest($this)->permission('appendTeamMember'))) {
            return false;
        }

        $permissions = app(AuthorizationRegistry::class)
            ->resolve($this->authorizationResource())
            ->fieldPermissions($actor, $quote);

        return ($permissions[self::MANAGER_SLOTS_FIELD] ?? null)?->visible ?? false;
    }

    /**
     * Whether the submitted team only ADDS to the persisted one: every
     * position up to the highest one currently occupied must come back
     * carrying exactly the same user (or the same emptiness), and only the
     * positions BEYOND it may differ.
     *
     * That prefix rule is the whole grant (decisione utente 2026-09-08,
     * "congelati, si aggiunge in coda"): a removal empties a frozen position,
     * a reassignment replaces its occupant and a reorder swaps two of them —
     * all three break the comparison below, and none of them can be dressed
     * up as an addition. The gaps a removed manager left behind are frozen
     * too: an empty slot inside the prefix is part of the arrangement the
     * actor may not touch, only the tail is theirs.
     *
     * @param  array<int, array{position: int}>  $incoming  userId => pivot, as ManagerPositions::syncMap() builds it
     * @param  array<int, array{position: int}>  $persisted  same shape, read off `quote_user`
     */
    private function isPureTeamAppend(Quote $quote, array $incoming, array $persisted): bool
    {
        $before = $this->frozenSlots($quote, $persisted);
        $after = $this->slotsByPosition($incoming);
        $frozenUpTo = $before === [] ? 0 : max(array_keys($before));

        for ($position = 1; $position <= $frozenUpTo; $position++) {
            if (($after[$position] ?? null) !== ($before[$position] ?? null)) {
                return false;
            }
        }

        return true;
    }

    /**
     * The arrangement the append-only actor may not touch: the `quote_user`
     * pivot, PLUS the OPERATOR slot whenever `quotes.operator_id` names one.
     *
     * Both sources, not just the pivot, because the operator is the one slot
     * that is also a denormalized column (spec 0087, INV-2) and the only one
     * that decides row VISIBILITY (spec 0049, D-3): handing it over is the
     * heaviest write this block can make, so it must stay frozen even on a
     * record whose pivot lost the row. The column can only ever ADD the
     * position here — where the pivot already fills it the two agree by
     * INV-2, and the pivot stays the reading of every other slot.
     *
     * @param  array<int, array{position: int}>  $persisted  userId => pivot, read off `quote_user`
     * @return array<int, int> position => userId
     */
    private function frozenSlots(Quote $quote, array $persisted): array
    {
        $slots = $this->slotsByPosition($persisted);
        $operatorId = $quote->operator_id === null ? null : (int) $quote->operator_id;

        if ($operatorId !== null && ! isset($slots[ManagerPositions::OPERATOR])) {
            $slots[ManagerPositions::OPERATOR] = $operatorId;
        }

        return $slots;
    }

    /**
     * Flips a `userId => ['position' => n]` sync map into the `position =>
     * userId` reading the prefix comparison needs.
     *
     * @param  array<int, array{position: int}>  $syncMap
     * @return array<int, int>
     */
    private function slotsByPosition(array $syncMap): array
    {
        $slots = [];

        foreach ($syncMap as $userId => $pivot) {
            $slots[$pivot['position']] = (int) $userId;
        }

        return $slots;
    }

    /**
     * Direttiva utente 2026-09-09, rev-2 (decisione utente): on THIS channel
     * the client's fiscal identity is an INVARIANT of the record, not merely a
     * gate on the transition — the panel refuses to save a request that SITS
     * in `closed_won` while its client carries neither codice fiscale nor
     * partita IVA, whatever else the submit changes. That is what surfaces the
     * requests closed BEFORE the rule existed: on those, the transition gate
     * in RequestWorkflowStatusWriter never fires again (spec 0083 AC-026: a
     * status that does not change is not an advance, and the panel does not
     * even send the key).
     *
     * Deliberately HERE and not in updateWork(): this FormRequest is the work
     * panel's own channel, so the inline grid cells that bypass it stay
     * editable on those same records — rescheduling a callback in-cell is not
     * the moment to demand an anagraphic. The grid's status cell remains
     * covered by the transition gate, which every channel reaches.
     *
     * The predicate is the writer's own (one rule, one place), fed the
     * SUBMITTED client block: filling the codice fiscale and saving in the
     * same request satisfies it.
     */
    private function validateClientFiscalIdentity(Validator $validator, Quote $quote): void
    {
        if ($validator->errors()->isNotEmpty()) {
            return; // The submitted card is not well-formed enough to read yet.
        }

        $submitted = $this->input('quote_workflow_status_id');
        $isTransition = is_numeric($submitted) && (int) $submitted !== $quote->quote_workflow_status_id;
        $resultingStatusId = $isTransition ? (int) $submitted : $quote->quote_workflow_status_id;
        $quote->loadMissing('opportunity');

        if ($resultingStatusId === null || ! $quote->opportunity instanceof Model) {
            return;
        }

        if (QuoteWorkflowStatus::query()->find($resultingStatusId)?->group !== WorkflowStatusGroup::ClosedWon) {
            return;
        }

        if (app(RequestWorkflowStatusWriter::class)->hasFiscalIdentity($this->opportunityForFiscalCheck($quote->opportunity), $this->clientProfilePayload())) {
            return;
        }

        // With a client being changed the identity cards are hidden: the
        // select is the control the operator can act on.
        $validator->errors()->add($this->changesRegistry() ? 'registry_id' : 'client_identity', __($isTransition
            ? 'request-management.fiscal_identity_required_for_status'
            : 'request-management.fiscal_identity_required_on_closed_won'));
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            /** @var Quote $quote */
            $quote = $this->route('quote');

            $this->validateProductLines($validator);
            $this->validateManagerSlots($validator);
            $this->validateRewards($validator, $quote);
            // Spec 0077 / user directive 2026-08-07: an opportunity managed on
            // a `single` product category carries one offer row. Same shared
            // check the quotes endpoints run.
            $this->enforceSingleOfferLine($validator, $quote);
            // Same set check the quotes endpoints run (spec 0083 AC-021),
            // resolved against the SUBMITTED `offer_lines` when this payload
            // carries them (the trait's own transient quote), else against the
            // Offerta's persisted ones.
            $this->validateQuoteWorkflowStatus($validator, $quote);
            // Spec 0102, D-3/AC-044/045: the panel's mirror of the writer's
            // own closing/validating-group gate, keyed on `offer_lines` so
            // the panel can attach the 422 to the lines block instead of a
            // generic toast. QuoteWorkflowStatusWriter::apply() (reached via
            // RequestManagementService::applyWorkflowStatus()) stays the
            // actual enforcing gate — this only pre-empts it with the same
            // rejection.
            $this->validateQuoteWorkflowStatusRequiresOfferLine($validator, $quote);
            $this->validateClientProfile($validator);
            // Decisione utente 2026-09-09: the fiscal identity is an INVARIANT
            // on this channel, not only a transition gate — see the method.
            $this->validateClientFiscalIdentity($validator, $quote);
            // Write-path counterpart of the `permissions` block (spec 0004/
            // 0008): a field the actor's role may not edit is rejected 422
            // when its value actually CHANGES, so the panel's per-field
            // gating is not frontend-only.
            $this->enforceFieldPermissions($validator);
        });
    }
}
