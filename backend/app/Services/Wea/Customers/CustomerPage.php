<?php

declare(strict_types=1);

namespace App\Services\Wea\Customers;

/**
 * One page of presented customers plus the total of the filtered list.
 */
final readonly class CustomerPage
{
    /**
     * @param  list<array<string, mixed>>  $items
     */
    public function __construct(
        public array $items,
        public int $total,
    ) {}
}
