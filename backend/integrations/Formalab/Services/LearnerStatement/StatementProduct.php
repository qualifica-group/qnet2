<?php

declare(strict_types=1);

namespace Integrations\Formalab\Services\LearnerStatement;

use App\Models\Product;

/**
 * The legacy products the prospetto recognizes (spec 0427), configured in
 * `formalab.learner_statement.*` by legacy source and id: the learner revenue
 * service, the learner cost and the partner commission expense reports.
 */
final class StatementProduct
{
    public static function is(?Product $product, string $configKey): bool
    {
        $wanted = config('formalab.learner_statement.'.$configKey);

        return $product !== null
            && $product->old_source === $wanted['old_source']
            && (int) $product->old_id === (int) $wanted['old_id'];
    }
}
