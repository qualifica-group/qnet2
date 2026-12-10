<?php

declare(strict_types=1);

namespace App\Http\Requests\AiAssistant\Sections;

use App\Services\AiAssistant\Settings\AiWritePolicy;
use Illuminate\Contracts\Validation\Validator;

/**
 * The write policy: the object of the contract, Italian keys. The keys are let through as they come; shape
 * and intervals are checked by the policy itself, so that every refusal has one of the two fixed reasons.
 */
class WritesSectionRequest extends SettingsSectionRequest
{
    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return array_fill_keys(array_keys((new AiWritePolicy)->toArray()), ['sometimes']);
    }

    /** A key outside the contract is refused, not dropped by `validated()`: the save would answer 200 with the key ignored. */
    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            foreach (array_keys(array_diff_key($this->json()->all(), $this->rules())) as $key) {
                $validator->errors()->add((string) $key, __('The write policy is not valid.'));
            }
        });
    }
}
