<?php

declare(strict_types=1);

namespace App\Services\AiAssistant\Settings;

/**
 * Cross-checks between operating parameters and the queue (spec 0456, ADR 0029 rule 3): a value that
 * would let a turn outlive its job is refused with a fixed text. The two queue timeouts are
 * infrastructure and come from the caller; a null one means the queue does not declare it.
 */
final class AiOperatingParameterRules
{
    /**
     * The fixed text when the models of the chain, each at the model timeout, do not fit in the turn duration.
     */
    public static function chainViolation(AiOperatingParameters $parameters, int $chainLength): ?string
    {
        return $chainLength * (int) $parameters->get('timeout_seconds') > (int) $parameters->get('agent.max_turn_seconds')
            ? __('The models of the chain, each at the model timeout, must fit in the turn duration.')
            : null;
    }

    /**
     * @param  int  $chainLength  main model plus fallbacks
     * @param  int|null  $processTimeout  seconds a queue process lives before it is killed
     * @param  int|null  $retryAfter  seconds after which the queue hands a job to another worker
     * @return array<string, string> field to change => fixed text; empty when everything fits
     */
    public static function violations(AiOperatingParameters $parameters, int $chainLength, ?int $processTimeout, ?int $retryAfter): array
    {
        $turn = (int) $parameters->get('agent.max_turn_seconds');
        $model = (int) $parameters->get('timeout_seconds');
        $longestJob = $turn + $model + (int) $parameters->get('connector.timeout_seconds');
        $violations = [];

        // Step 1: the longest job fits under the process timeout, or under retry_after when none is declared
        $ceiling = $processTimeout ?? $retryAfter;
        if ($ceiling !== null && $longestJob >= $ceiling) {
            $violations['agent.max_turn_seconds'] = $processTimeout !== null
                ? __('The turn duration plus the model and connector timeouts must stay under the queue process timeout.')
                : __('The turn duration plus the model and connector timeouts must stay under the queue retry_after.');
        }

        // Step 2: the process timeout of the queue is under retry_after
        if ($processTimeout !== null && $retryAfter !== null && $processTimeout >= $retryAfter) {
            $violations['queue'] = __('The queue process timeout must stay under the queue retry_after.');
        }

        // Step 3: every model of the chain may take its full timeout inside the turn
        $chainText = self::chainViolation($parameters, $chainLength);
        if ($chainText !== null) {
            $violations['agent.max_turn_seconds'] = $chainText;
        }

        // Step 4: the preview lives for the lifetime minus the margin, so the margin leaves some of it
        if ((int) $parameters->get('agent.preview_margin_seconds') >= (int) $parameters->get('agent.preview_ttl_seconds')) {
            $violations['agent.preview_margin_seconds'] = __('The preview margin must be shorter than the preview lifetime.');
        }

        // Step 5: a reservation outlives the longest call it covers, or a live call is closed as expired and counted twice
        if ((int) $parameters->get('costs.reservation_ttl_minutes') * 60 <= $model) {
            $violations['costs.reservation_ttl_minutes'] = __('The cost reservation lifetime must be longer than the model timeout.');
        }

        return $violations;
    }
}
