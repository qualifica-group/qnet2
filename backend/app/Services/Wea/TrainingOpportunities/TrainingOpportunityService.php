<?php

declare(strict_types=1);

namespace App\Services\Wea\TrainingOpportunities;

/**
 * GET /api/wea/opportunities/formazione: one page of the training opportunities with their
 * learners, shaped like the legacy `OpportunityController::formazione`.
 */
final class TrainingOpportunityService
{
    public function __construct(
        private readonly TrainingOpportunityQuery $query,
        private readonly TrainingOpportunityLoader $loader,
        private readonly TrainingOpportunityPresenter $presenter,
    ) {}

    /**
     * @param  array<string, mixed>  $filters  validated request input
     * @return array{items: list<array<string, mixed>>, total: int, page: int, per_page: int}
     */
    public function page(array $filters): array
    {
        // Step 1: the requested page (the legacy always paginates)
        $perPage = (int) ($filters['per_page'] ?? TrainingOpportunityCatalogue::DEFAULT_PER_PAGE);
        $page = (int) ($filters['page'] ?? 1);
        $paginator = $this->query->build($filters)->paginate($perPage, ['opportunities.*'], 'page', $page);
        $rows = collect($paginator->items());

        // Step 2: one query per source for the whole page
        $context = $this->loader->load($rows);

        // Step 3: the legacy shape
        return [
            'items' => $rows->map(fn (object $row): array => $this->presenter->present($row, $context))->values()->all(),
            'total' => $paginator->total(),
            'page' => $page,
            'per_page' => $perPage,
        ];
    }
}
