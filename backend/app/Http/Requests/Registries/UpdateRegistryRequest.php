<?php

namespace App\Http\Requests\Registries;

use App\DataObjects\Registries\UpdateRegistryData;
use App\Enums\AgreementStatusEnum;
use App\Enums\SizeClassEnum;
use App\Http\Requests\Concerns\EnforcesFieldPermissions;
use App\Http\Requests\Concerns\ValidatesManagerSlots;
use App\Http\Requests\Concerns\ValidatesPhoneUniqueness;
use App\Http\Requests\Concerns\ValidatesPrimaryReferent;
use App\Http\Requests\Concerns\ValidatesUserProfile;
use App\Models\Referent;
use App\Models\Registry;
use App\Rules\ActiveSector;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validates the payload for PUT/PATCH /api/registries/{registry} (spec 0020).
 * Every field is `sometimes` to support partial PATCH updates:
 * `source_id:null` clears the source; `personal_data` is optional (absent
 * leaves the card untouched, mirrors UpdateReferentRequest).
 *
 * Authorization is intentionally NOT handled here (it stays in the
 * controller via authorize('update', $registry)). EnforcesFieldPermissions
 * (spec 0004) additionally rejects any submitted field the actor cannot edit
 * on this specific $registry.
 */
class UpdateRegistryRequest extends FormRequest
{
    use EnforcesFieldPermissions;
    use ValidatesManagerSlots;
    use ValidatesPhoneUniqueness;
    use ValidatesPrimaryReferent;
    use ValidatesUserProfile;

    public function authorize(): bool
    {
        // Authorization handled in the controller via the RegistryPolicy.
        return true;
    }

    /**
     * Codice fiscale and partita IVA must be free among the anagrafiche (user
     * directive 2026-12-21), phone numbers across users, anagrafiche and
     * referenti (user directive 2026-08-06), the registry under
     * edit excluded — keeping its own values must stay a no-op, not a collision
     * with itself.
     *
     * @return class-string<Registry>
     */
    protected function identityUniquenessOwner(): ?string
    {
        return Registry::class;
    }

    protected function identityUniquenessOwnerId(): ?int
    {
        /** @var Registry|null $registry */
        $registry = $this->route('registry');

        return $registry?->id;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return array_merge([
            'source_id' => ['sometimes', 'nullable', 'integer', Rule::exists('sources', 'id')],
            'sector_ids' => ['sometimes', 'array'],
            'sector_ids.*' => ['integer', new ActiveSector($this->linkedSectorIds())],
            'referent_ids' => ['sometimes', 'array'],
            'referent_ids.*' => ['integer', Rule::exists('referents', 'id')],
            'primary_referent_id' => ['sometimes', 'nullable', 'integer', Rule::exists('referents', 'id')],
            'secondary_referent_id' => ['sometimes', 'nullable', 'integer', Rule::exists('referents', 'id')],
            // Supervisor is an INTERNAL user (like managers); commercial/reporter
            // stay external referents.
            'supervisor_id' => ['sometimes', 'nullable', 'integer', Rule::exists('users', 'id')],
            'commercial_id' => ['sometimes', 'nullable', 'integer', Rule::exists('referents', 'id')],
            'commercial_partner_id' => ['sometimes', 'nullable', 'integer', Rule::exists('referents', 'id')],
            'reporter_id' => ['sometimes', 'nullable', 'integer', Rule::exists('referents', 'id')],
            'vat_group' => ['sometimes', 'nullable', 'string', 'max:191'],
            'is_supplier' => ['sometimes', 'boolean'],
            'is_qualified_supplier' => ['sometimes', 'boolean'],
            'agreement_status' => ['sometimes', 'nullable', Rule::enum(AgreementStatusEnum::class)],
            'agreement_notes' => ['sometimes', 'nullable', 'string', 'max:5000'],
            'general_notes' => ['sometimes', 'nullable', 'string', 'max:5000'],
            'size_class' => ['sometimes', 'nullable', Rule::enum(SizeClassEnum::class)],
            'employee_count' => ['sometimes', 'nullable', 'integer', 'min:0'],
        ], $this->managerSlotsRules(), $this->profileRules());
    }

    /**
     * Sectors already linked to the registry under edit: they stay valid even
     * once deactivated (spec 0212 D-2), only a NEW link must be active.
     *
     * @return array<int, int>
     */
    private function linkedSectorIds(): array
    {
        /** @var Registry|null $registry */
        $registry = $this->route('registry');

        if ($registry === null) {
            return [];
        }

        return $registry->sectors()->pluck('sectors.id')->map(static fn ($id): int => (int) $id)->all();
    }

    /**
     * Apply the per-type contact `value` rules for the nested profile and
     * the field-level authorization gate (spec 0004).
     */
    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $this->validateProfile($validator);
            $this->validatePhoneUniqueness($validator);
            $this->validateManagerSlots($validator);
            $this->validatePrimaryReferent($validator);
            $this->validateSecondaryReferent($validator);
            $this->enforceFieldPermissions($validator);
        });
    }

    /**
     * The submitted list wins; without one the registry keeps its linked
     * referents.
     *
     * @return array<int, int>
     */
    protected function resultingReferentIds(): array
    {
        if ($this->has('referent_ids')) {
            return $this->submittedReferentIds();
        }

        /** @var Registry $registry */
        $registry = $this->route('registry');

        return $registry->referents()->pluck('referents.id')->map(static fn ($id): int => (int) $id)->all();
    }

    /**
     * Its referenti may already hold the number it is given (user directive
     * 2026-11-11), the submitted links counting as they will be once saved.
     *
     * @return array<class-string<Model>, array<int, int>>
     */
    protected function phoneSharingOwners(): array
    {
        return [Referent::class => $this->resultingReferentIds()];
    }

    protected function authorizationResource(): string
    {
        return 'registries';
    }

    protected function authorizationModel(): ?Model
    {
        /** @var Registry $registry */
        $registry = $this->route('registry');

        return $registry;
    }

    /**
     * The validated payload as a typed DTO (no magic array crosses into the
     * Service — see standards/architecture.md → Data Transfer Objects). The
     * nested profile is read separately via toProfile() (ValidatesUserProfile).
     */
    public function toData(): UpdateRegistryData
    {
        /** @var array<string, mixed> $validated */
        $validated = $this->validated();

        return UpdateRegistryData::fromValidated($validated);
    }
}
