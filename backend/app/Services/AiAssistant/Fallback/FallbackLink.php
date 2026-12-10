<?php

declare(strict_types=1);

namespace App\Services\AiAssistant\Fallback;

use App\Services\AiAssistant\Model\AiModelClient;

/**
 * One model of the chain and the client that calls it. The first link is the main model.
 */
final readonly class FallbackLink
{
    public function __construct(public string $modelId, public AiModelClient $client) {}
}
