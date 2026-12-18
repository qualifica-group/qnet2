<?php

declare(strict_types=1);

namespace App\Services\Wea\Customers;

use App\Models\Registry;

/**
 * The page of `GET /api/wea/customers`: customers are the legal-person registries,
 * every related row of the page is loaded with one query per source.
 */
final class CustomerListService
{
    /** Relations read by the presenter: nothing is lazy-loaded while presenting. */
    private const array PAGE_RELATIONS = [
        'source',
        'sectors',
        'managers.personalData',
        'supervisor.personalData',
        'commercial.personalData.contacts',
        'reporter.personalData.contacts',
        'primaryReferent.personalData.contacts',
        'secondaryReferent.personalData.contacts',
        'personalData.contacts',
        'personalData.addresses.city',
        'personalData.addresses.province',
        'personalData.addresses.country',
    ];

    public function __construct(
        private readonly CustomerQuery $query,
        private readonly CustomerTags $tags,
        private readonly CustomerLogCounts $logCounts,
        private readonly CustomerPresenter $presenter,
    ) {}

    public function handle(CustomerListParams $params): CustomerPage
    {
        // Step 1: the filtered, sorted list of legal-person registries.
        $query = $this->query->build($params);

        // Step 2: the total before paging.
        $total = (clone $query)->reorder()->count();

        // Step 3: the page with its relations.
        $registries = $query
            ->with(self::PAGE_RELATIONS)
            ->limit($params->limit)
            ->offset($params->offset)
            ->get();

        // Step 4: the tags and log counts of the page, then the legacy shape of each customer.
        $tags = $this->tags->forRegistries($registries);
        $logs = $this->logCounts->forRegistries($registries);

        return new CustomerPage(
            items: $registries->map(fn (Registry $registry): array => $this->presenter->present($registry, $tags[$registry->id] ?? [], $logs[$registry->id] ?? 0))->all(),
            total: $total,
        );
    }
}
