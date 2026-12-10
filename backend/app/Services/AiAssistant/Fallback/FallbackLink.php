<?php

declare(strict_types=1);

namespace App\Services\AiAssistant\Fallback;

use App\Services\AiAssistant\Model\AiModelClient;

/**
 * One model of the chain and the client that calls it. The first link is the main model.
 * A reserve carries its own reasoning level and provider; the main model takes them from the request.
 */
final readonly class FallbackLink
{
    /** @param list<string> $preferredProviders */
    public function __construct(
        public string $modelId,
        public AiModelClient $client,
        public ?string $reasoningEffort = null,
        public array $preferredProviders = [],
    ) {}
}
