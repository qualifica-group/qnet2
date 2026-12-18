<?php

declare(strict_types=1);

namespace App\Services\Wea\OrderStudents;

use App\Models\WorkOrderCost;
use Integrations\Formalab\Services\LearnerStatement\LearnerStatement;

/**
 * The "ODA" (notula) of each learner: the learner cost of the work order whose
 * supplier is the learner's own registry (legacy: supplier company with the
 * learner's fiscal code). Only the amount survives the migration.
 */
final class LearnerNotulas
{
    /**
     * @return array<string, float> tax code => net amount of the learner's notula
     */
    public static function amounts(LearnerStatement $statement): array
    {
        $orders = $statement->costs->learnerOrdersBySupplier();

        if ($orders === []) {
            return [];
        }

        $amounts = WorkOrderCost::query()->whereIn('id', array_column($orders, 'id'))->pluck('net_amount', 'id');
        $byTaxCode = [];

        foreach ($statement->taxCodes() as $taxCode) {
            foreach ($statement->book->registryIdsOf($taxCode) as $registryId) {
                if (isset($orders[$registryId])) {
                    $byTaxCode[$taxCode] = (float) $amounts[$orders[$registryId]['id']];
                }
            }
        }

        return $byTaxCode;
    }
}
