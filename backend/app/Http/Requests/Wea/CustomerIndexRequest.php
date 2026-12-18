<?php

declare(strict_types=1);

namespace App\Http\Requests\Wea;

use App\Enums\SizeClassEnum;
use App\Services\Wea\Customers\CustomerLegacyMaps;
use App\Services\Wea\Customers\CustomerListParams;
use App\Services\Wea\Customers\CustomerSort;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Throwable;

/**
 * Input of GET /api/wea/customers: the parameters, defaults and limits of the legacy
 * `GET /api/v2/customers` (CompanyController::validateIndexRequest). Access is gated
 * by the route middleware (client key), not here.
 */
class CustomerIndexRequest extends FormRequest
{
    public const int DEFAULT_PER_PAGE = 15;

    public const int MAX_PER_PAGE = 100;

    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        $sortKeys = Rule::in(CustomerSort::allowed());
        $directions = Rule::in(CustomerSort::DIRECTIONS);

        return [
            'page' => ['sometimes', 'integer', 'min:1'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:'.self::MAX_PER_PAGE],
            'limit' => ['sometimes', 'integer', 'min:1', 'max:'.self::MAX_PER_PAGE],
            'offset' => ['sometimes', 'integer', 'min:0'],
            'sort_by' => ['sometimes', 'nullable', 'string', $sortKeys],
            'sort_direction' => ['sometimes', 'nullable', 'string', $directions],
            'sort' => ['sometimes', 'array'],
            'sort.by' => ['sometimes', 'nullable', 'string', $sortKeys],
            'sort.dir' => ['sometimes', 'nullable', 'string', $directions],
            'search' => ['sometimes', 'nullable', 'string'],
            'assigned_ids' => ['sometimes', 'nullable'],
            'is_supplier' => ['sometimes', 'nullable'],
            'stato_convenzione' => ['sometimes', 'nullable'],
            'agreement_status' => ['sometimes', 'nullable'],
            'classe_dimensionale' => ['sometimes', 'nullable'],
            'size_class' => ['sometimes', 'nullable'],
            'provinces' => ['sometimes', 'nullable'],
            'tags' => ['sometimes', 'nullable'],
            'created_at' => ['sometimes', 'nullable', 'date'],
            'updated_at' => ['sometimes', 'nullable', 'date'],
            'filters' => ['sometimes', 'array'],
        ];
    }

    public function toParams(): CustomerListParams
    {
        $limit = max(1, min(self::MAX_PER_PAGE, (int) $this->input('per_page', $this->input('limit', self::DEFAULT_PER_PAGE))));
        $page = max(1, (int) $this->input('page', 1));
        $offset = $this->filled('offset') ? max(0, (int) $this->input('offset')) : ($page - 1) * $limit;
        $search = trim((string) $this->input('search'));

        return new CustomerListParams(
            limit: $limit,
            offset: $offset,
            search: $search === '' ? null : $search,
            assignedIds: $this->positiveIntegers($this->input('assigned_ids')),
            isSupplier: $this->booleanFlags($this->input('is_supplier')),
            agreementStatuses: $this->agreementStatuses($this->input('stato_convenzione', $this->input('agreement_status'))),
            sizeClasses: $this->sizeClasses($this->input('classe_dimensionale', $this->input('size_class'))),
            provinces: $this->positiveIntegers($this->input('provinces')),
            tags: $this->positiveIntegers($this->input('tags')),
            createdAt: $this->calendarDay($this->input('created_at')),
            updatedAt: $this->calendarDay($this->input('updated_at')),
            sortBy: CustomerSort::resolve($this->input('sort.by', $this->input('sort_by'))),
            sortDirection: CustomerSort::direction($this->input('sort.dir', $this->input('sort_direction'))),
        );
    }

    /**
     * @return list<int>|null
     */
    private function positiveIntegers(mixed $value): ?array
    {
        $ids = collect($this->stringList($value))
            ->filter(static fn (string $item): bool => is_numeric($item))
            ->map(static fn (string $item): int => (int) $item)
            ->filter(static fn (int $item): bool => $item > 0)
            ->unique()
            ->values()
            ->all();

        return $ids === [] ? null : $ids;
    }

    /**
     * @return list<int>|null
     */
    private function booleanFlags(mixed $value): ?array
    {
        $flags = collect($this->stringList($value))
            ->map(static fn (string $item): int => in_array($item, ['1', 'true'], true) ? 1 : 0)
            ->unique()
            ->values()
            ->all();

        return $flags === [] ? null : $flags;
    }

    /**
     * @return list<string>|null
     */
    private function agreementStatuses(mixed $value): ?array
    {
        $codes = $this->positiveIntegers($value);

        if ($codes === null) {
            return null;
        }

        // A code the legacy does not know still filters: the list then matches nothing, as in the legacy.
        return array_keys(array_filter(CustomerLegacyMaps::AGREEMENT_CODES, static fn (int $code): bool => in_array($code, $codes, true)));
    }

    /**
     * @return list<string>|null
     */
    private function sizeClasses(mixed $value): ?array
    {
        $items = $this->stringList($value);

        if ($items === []) {
            return null;
        }

        $legacy = array_flip(CustomerLegacyMaps::SIZE_CLASSES);

        return collect($items)
            ->map(static fn (string $item): string => $legacy[$item] ?? $item)
            ->filter(static fn (string $item): bool => SizeClassEnum::tryFrom($item) !== null)
            ->unique()
            ->values()
            ->all();
    }

    private function calendarDay(mixed $value): ?string
    {
        $value = is_array($value) ? ($value[0] ?? null) : $value;

        if (! is_string($value) || trim($value) === '') {
            return null;
        }

        try {
            return Carbon::parse(trim($value))->toDateString();
        } catch (Throwable) {
            return null;
        }
    }

    /**
     * A JSON array, an array or a comma list, as lowercase unique items (CompanyController::parseStringList).
     *
     * @return list<string>
     */
    private function stringList(mixed $value): array
    {
        if ($value === null || $value === '') {
            return [];
        }

        if (is_array($value)) {
            $values = $value;
        } else {
            $decoded = json_decode((string) $value, true);
            $values = json_last_error() === JSON_ERROR_NONE && is_array($decoded) ? $decoded : explode(',', (string) $value);
        }

        return collect($values)
            ->map(static fn ($item): string => strtolower(trim((string) $item)))
            ->filter(static fn (string $item): bool => $item !== '')
            ->unique()
            ->values()
            ->all();
    }
}
