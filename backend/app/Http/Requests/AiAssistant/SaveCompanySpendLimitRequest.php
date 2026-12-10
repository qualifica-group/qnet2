<?php

declare(strict_types=1);

namespace App\Http\Requests\AiAssistant;

use App\Enums\AiSpendPeriod;
use App\Models\AiSpendLimit;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * The company-wide limit and its period (spec 0458). Authorization is the `super-admin` route middleware.
 */
class SaveCompanySpendLimitRequest extends FormRequest
{
    use NormalizesSpendLimitInput;

    protected function prepareForValidation(): void
    {
        $this->normalizeSpendLimitInput(['amount_usd']);
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'period' => ['required', Rule::enum(AiSpendPeriod::class)],
            'amount_usd' => ['present', ...AiSpendLimit::AMOUNT_RULES],
        ];
    }
}
