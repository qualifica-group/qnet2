<?php

declare(strict_types=1);

namespace App\Http\Requests\AiAssistant;

use App\Enums\AiSpendPeriod;
use App\Models\AiSpendLimit;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * The period of the functions and the rows changed in the page (spec 0458). Authorization is the `super-admin`
 * route middleware. A function that is not active is refused.
 */
class SaveFunctionSpendLimitsRequest extends FormRequest
{
    use NormalizesSpendLimitInput;

    protected function prepareForValidation(): void
    {
        $this->normalizeSpendLimitInput([], ['amount_usd', 'member_amount_usd']);
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'period' => ['required', Rule::enum(AiSpendPeriod::class)],
            'items' => ['present', 'array'],
            'items.*.id' => ['required', 'integer', 'distinct', Rule::exists('business_functions', 'id')->where('is_active', true)],
            'items.*.amount_usd' => ['present', ...AiSpendLimit::AMOUNT_RULES],
            'items.*.member_amount_usd' => ['present', ...AiSpendLimit::AMOUNT_RULES],
        ];
    }
}
