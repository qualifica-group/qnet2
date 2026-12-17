<?php

declare(strict_types=1);

namespace App\Http\Requests\Wea;

use App\Services\Wea\Orders\OrderListQuery;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Parameters of GET /api/wea/orders: the names, defaults and limits of the legacy
 * `OrderController::index` (spec 0464, D-7). `ag_grid_filters` is accepted and ignored: it
 * is the filter model of the legacy grid and WeA does not send it.
 */
class OrderIndexRequest extends FormRequest
{
    public const int DEFAULT_PER_PAGE = 15;

    public const int MAX_PER_PAGE = 500;

    /** `orders.status` values the legacy accepts (-1 = all). */
    private const array STATUSES = [-1, 1, 2, 3, 4];

    /** Legacy `services.spec_service` codes (OrderController::ALLOWED_SERVICES). */
    public const array SERVICES = ['1', '2', '3', '4', '5', '6', '7', '8', '9', '10', '11', '12', '13', '15', '16', '17', '18'];

    /** Legacy `progress.id` values of the consultancy status (STATO_CONSULENZA_VALUES). */
    private const array CONSULTANCY_STATUSES = ['1', '2', '3', '4', '5', '6', '7', '8', '9', '10', '11', '12', '13', '14', '15', '16', '17', '18'];

    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'page' => ['sometimes', 'integer', 'min:1'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:'.self::MAX_PER_PAGE],
            'search' => ['sometimes', 'nullable', 'string', 'max:255'],
            'status' => ['sometimes', 'nullable', 'integer', Rule::in(self::STATUSES)],
            'customer_id' => ['sometimes', 'nullable', 'integer'],
            'month' => ['sometimes', 'nullable', 'integer', 'min:1', 'max:12'],
            'filter_service' => ['sometimes', 'nullable', 'string', Rule::in(self::SERVICES)],
            'filter_status_consulenza' => ['sometimes', 'nullable', 'string', Rule::in(self::CONSULTANCY_STATUSES)],
            'filter_user' => ['sometimes', 'nullable', 'integer'],
            'business_unit_id' => ['sometimes', 'nullable', 'integer'],
            'societa_aziendale_id' => ['sometimes', 'nullable', 'integer'],
            'sede_operativa_id' => ['sometimes', 'nullable', 'integer'],
            'sort_by' => ['sometimes', 'nullable', 'string', Rule::in(OrderListQuery::sortKeys())],
            'sort_direction' => ['sometimes', 'nullable', 'string', Rule::in(['asc', 'desc'])],
            'ag_grid_filters' => ['sometimes', 'nullable', 'array'],
        ];
    }

    public function page(): int
    {
        return (int) ($this->validated('page') ?? 1);
    }

    public function perPage(): int
    {
        return (int) ($this->validated('per_page') ?? self::DEFAULT_PER_PAGE);
    }

    /** The legacy `filter_service` as a number, null when absent or empty. */
    public function serviceCode(): ?int
    {
        $code = $this->validated('filter_service');

        return $code === null || $code === '' ? null : (int) $code;
    }
}
