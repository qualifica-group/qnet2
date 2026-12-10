<?php

declare(strict_types=1);

namespace App\Services\AiAssistant\Agent\OpenRouter;

use App\Services\AiAssistant\Catalog\OpenRouterRouting;
use App\Services\AiAssistant\Model\ModelRequest;

/**
 * The `provider` block of the request: the criteria of the settings and the price ceiling the call was
 * reserved with, both already in the request, with the provider preferences of the main model.
 */
final class OpenRouterRoutingOptions
{
    public function __construct(private readonly OpenRouterRouting $routing) {}

    /**
     * @return array<string, mixed>
     */
    public function provider(ModelRequest $request): array
    {
        $maxPrice = $request->routing['max_price'] ?? null;

        return $this->routing->provider($request->routing, $request->preferredProviders, is_array($maxPrice) ? $maxPrice : null);
    }
}
