<?php

declare(strict_types=1);

namespace App\Services\AiAssistant\Agent\OpenRouter;

use App\Services\AiAssistant\Model\ModelRequest;

/**
 * The `provider` block of the request: the routing of the settings with the price ceiling the call was
 * reserved with, both already in the request. The provider preference and the order of providers are
 * added here.
 */
final class OpenRouterRoutingOptions
{
    /**
     * @return array<string, mixed>
     */
    public function provider(ModelRequest $request): array
    {
        return $request->routing;
    }
}
