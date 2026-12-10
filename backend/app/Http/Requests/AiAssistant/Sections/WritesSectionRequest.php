<?php

declare(strict_types=1);

namespace App\Http\Requests\AiAssistant\Sections;

use App\Services\AiAssistant\Settings\AiWritePolicy;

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
}
