<?php

declare(strict_types=1);

namespace App\Services\Wea\Offers;

/**
 * `GET /api/wea/offers` (spec 0464): the page of offers in the legacy shape.
 */
final class OfferListService
{
    public function __construct(
        private readonly OfferListQuery $query,
        private readonly OfferPageLoader $loader,
        private readonly OfferPresenter $presenter,
    ) {}

    /**
     * @param  array<string, mixed>  $filters  validated OfferIndexRequest input
     * @return array{items: list<array<string, mixed>>, total: int}
     */
    public function handle(array $filters, int $page, int $limit): array
    {
        // Step 1: the page of offers, filtered and ordered.
        $paginator = $this->query->paginate($filters, $page, $limit);
        $quotes = $paginator->getCollection();

        // Step 2: every record they reference, one query per source.
        $data = $this->loader->load($quotes);

        // Step 3: the legacy shape.
        return [
            'items' => $quotes->map(fn ($quote): array => $this->presenter->present($quote, $data))->values()->all(),
            'total' => $paginator->total(),
        ];
    }
}
