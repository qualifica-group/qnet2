<?php

declare(strict_types=1);

namespace App\Services\AiAssistant\Fallback;

/**
 * A refusal of the reserve list: where it is (1-based), a fixed code and a fixed text.
 */
final readonly class FallbackRejection
{
    public function __construct(public int $position, public string $code, public string $message) {}
}
