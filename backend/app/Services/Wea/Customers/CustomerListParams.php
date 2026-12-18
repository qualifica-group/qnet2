<?php

declare(strict_types=1);

namespace App\Services\Wea\Customers;

/**
 * Validated `/api/wea/customers` input (spec 0464, D-7), already in qnet-2 terms
 * where the legacy filter has an equivalent: agreement statuses are enum values,
 * size classes enum values; assigned ids, provinces and tags stay legacy ids.
 */
final readonly class CustomerListParams
{
    /**
     * @param  list<int>|null  $assignedIds  legacy user ids
     * @param  list<int>|null  $isSupplier  1/0 flags
     * @param  list<string>|null  $agreementStatuses  AgreementStatusEnum values
     * @param  list<string>|null  $sizeClasses  SizeClassEnum values
     * @param  list<int>|null  $provinces  legacy `provincies` row ids
     * @param  list<int>|null  $tags  legacy tag ids
     */
    public function __construct(
        public int $limit,
        public int $offset,
        public ?string $search,
        public ?array $assignedIds,
        public ?array $isSupplier,
        public ?array $agreementStatuses,
        public ?array $sizeClasses,
        public ?array $provinces,
        public ?array $tags,
        public ?string $createdAt,
        public ?string $updatedAt,
        public string $sortBy,
        public string $sortDirection,
    ) {}
}
