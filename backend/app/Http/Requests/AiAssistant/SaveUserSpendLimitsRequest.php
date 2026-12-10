<?php

declare(strict_types=1);

namespace App\Http\Requests\AiAssistant;

use App\Enums\AiSpendPeriod;
use App\Models\AiSpendLimit;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * The general limit for each person, its period and the own limits changed in the page (spec 0458). Authorization
 * is the `super-admin` route middleware. A person who is not active or a technical user is refused.
 */
class SaveUserSpendLimitsRequest extends FormRequest
{
    use NormalizesSpendLimitInput;

    protected function prepareForValidation(): void
    {
        $this->normalizeSpendLimitInput(['default_amount_usd'], ['amount_usd']);
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'period' => ['required', Rule::enum(AiSpendPeriod::class)],
            'default_amount_usd' => ['present', ...AiSpendLimit::AMOUNT_RULES],
            'items' => ['present', 'array'],
            'items.*.id' => ['required', 'integer', 'distinct', Rule::exists('users', 'id')->where(fn ($query) => $query
                ->where('is_active', true)
                ->where('is_service_account', false))],
            'items.*.amount_usd' => ['present', ...AiSpendLimit::AMOUNT_RULES],
        ];
    }
}
