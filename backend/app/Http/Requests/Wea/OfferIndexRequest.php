<?php

declare(strict_types=1);

namespace App\Http\Requests\Wea;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Parameters of GET /api/wea/offers: the same names, rules and limits as the
 * legacy `OfferController::index` (spec 0464, D-7).
 */
class OfferIndexRequest extends FormRequest
{
    public const int DEFAULT_LIMIT = 50;

    public const int MAX_LIMIT = 100;

    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'search' => ['sometimes', 'nullable', 'string', 'max:255'],
            'customer_id' => ['sometimes', 'nullable', 'integer'],
            'opportunity_id' => ['sometimes', 'nullable', 'integer'],
            'assigned_to' => ['sometimes', 'nullable', 'integer'],
            'business_unit' => ['sometimes', 'nullable', 'integer'],
            'sede_id' => ['sometimes', 'nullable', 'integer'],
            'status_quotation' => ['sometimes', 'nullable', 'integer', 'in:0,1,2,3,4,5,6'],
            'date_from' => ['sometimes', 'nullable', 'date'],
            'date_to' => ['sometimes', 'nullable', 'date'],
            'page' => ['sometimes', 'nullable', 'integer', 'min:1'],
            'limit' => ['sometimes', 'nullable', 'integer', 'min:1', 'max:'.self::MAX_LIMIT],
        ];
    }

    public function page(): int
    {
        return (int) ($this->validated('page') ?? 1);
    }

    public function limit(): int
    {
        return (int) ($this->validated('limit') ?? self::DEFAULT_LIMIT);
    }
}
