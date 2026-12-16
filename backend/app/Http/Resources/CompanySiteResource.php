<?php

namespace App\Http\Resources;

use App\Authorization\LegacyIdVisibility;
use App\Models\CompanySite;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Str;

/**
 * @mixin CompanySite
 *
 * Full company-site shape (spec 0020): the site's own fields plus its nested
 * personal-data card (contacts + address) via PersonalDataResource — exactly
 * like RegistryResource — and the owned banks. The former "Altro" section AND
 * the client-specific ERP settings (proforma/invoice progressives,
 * quotation_*) are universal custom fields (spec 0021), serialized
 * generically via the custom-fields decorator. The six responsibles are
 * native (spec 0462): `{field}_id` plus `{field}: {id, label}|null`.
 */
class CompanySiteResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return array_merge($this->coreFields($request), $this->settingsFields(), $this->responsibleFields());
    }

    /**
     * @return array<string, mixed>
     */
    private function coreFields(Request $request): array
    {
        return [
            'id' => $this->id,
            'old_id' => $this->when(LegacyIdVisibility::allows($request->user()), $this->old_id),
            'name' => $this->name,
            'notes' => $this->notes,
            'is_default' => $this->is_default,
            'logo_url' => $this->logoDataUri(),
            // The nested personal-data tree (card + contacts + address), or
            // null — always present as a key (the Service always eager-loads
            // `personalData.contacts`/`personalData.addresses`), mirrors
            // RegistryResource.
            'personal_data' => $this->personalData !== null
                ? new PersonalDataResource($this->personalData)
                : null,
            'banks' => CompanySiteBankResource::collection($this->whenLoaded('banks')),
            'created_at' => $this->created_at,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function settingsFields(): array
    {
        return [
            'company_id' => $this->company_id,
            'company' => $this->when(
                $this->relationLoaded('company') && $this->company !== null,
                fn (): array => ['id' => $this->company->id, 'label' => $this->company->denomination],
            ),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function responsibleFields(): array
    {
        $fields = [];

        foreach (CompanySite::RESPONSIBLES as $column => $relation) {
            $user = $this->relationLoaded($relation) ? $this->{$relation} : null;
            $fields[$column] = $this->{$column};
            $fields[Str::snake($relation)] = $user === null ? null : ['id' => $user->id, 'label' => $user->name];
        }

        return $fields;
    }
}
