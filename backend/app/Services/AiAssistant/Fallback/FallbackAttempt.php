<?php

declare(strict_types=1);

namespace App\Services\AiAssistant\Fallback;

/**
 * One line of the attempts register: the model called, how it ended, how long it took.
 */
final readonly class FallbackAttempt
{
    public function __construct(
        public string $modelId,
        public FallbackOutcome $outcome,
        public int $durationMs,
    ) {}
}
