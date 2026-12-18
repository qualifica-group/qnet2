<?php

declare(strict_types=1);

namespace App\Services\Wea\OrderStudents;

use App\Models\WorkOrder;
use Integrations\Formalab\Services\LearnerStatement\LearnerStatementLoader;

/**
 * Body of the legacy `GET /api/v2/orders/{orderId}/students` (spec 0464): the
 * learners of the work order's Formalab edition with their hours and amounts,
 * plus the cost summary. The figures come from the "Prospetto contabile
 * discenti" services, so the two always agree.
 */
final class OrderStudentsService
{
    public function __construct(
        private readonly LearnerStatementLoader $loader,
        private readonly StudentRows $rows,
        private readonly CostSummary $summary,
    ) {}

    /**
     * @return array{discenti: list<array<string, mixed>>, riepilogo_costi: array<string, mixed>|null}
     */
    public function handle(WorkOrder $workOrder, ?int $legacyOrderId): array
    {
        // Step 1: no Formalab edition chosen means no learners
        if (! $this->loader->isEligible($workOrder) || $this->loader->chosenEditionId($workOrder) === null) {
            return $this->empty();
        }

        // Step 2: the class with its learners (Formalab unreachable or empty class = no learners)
        $statement = $this->loader->load($workOrder);

        if (! $statement->hasLearners()) {
            return $this->empty();
        }

        // Step 3: learner rows, then the cost summary computed over them
        $students = $this->rows->build($statement, $legacyOrderId);

        return [
            'discenti' => $students,
            'riepilogo_costi' => $this->summary->build($statement, $students),
        ];
    }

    /**
     * @return array{discenti: list<never>, riepilogo_costi: null}
     */
    private function empty(): array
    {
        return ['discenti' => [], 'riepilogo_costi' => null];
    }
}
