<?php

declare(strict_types=1);

namespace App\Services\AiAssistant\Catalog;

use App\Enums\AiService;
use App\Services\AiAssistant\Anthropic\AnthropicModelCatalog;
use App\Services\AiAssistant\OpenAi\OpenAiModelCatalog;
use App\Services\AiAssistant\Settings\OpenRouterCatalog;
use Illuminate\Contracts\Container\Container;
use LogicException;

/**
 * The catalog of each service (spec 0456), as `AiModelClients` is for the adapters: the settings ask for
 * the one of the service in force and never name a catalog. A service gets its row when its catalog exists.
 */
final class ModelCatalogs
{
    /** @var array<string, class-string<ModelCatalog>> */
    private const array CATALOGS = [
        'openrouter' => OpenRouterCatalog::class,
        'anthropic' => AnthropicModelCatalog::class,
        'openai' => OpenAiModelCatalog::class,
    ];

    public function __construct(private readonly Container $container) {}

    public function openRouter(): OpenRouterCatalog
    {
        return $this->container->make(OpenRouterCatalog::class);
    }

    public function for(AiService $service): ModelCatalog
    {
        $catalog = self::CATALOGS[$service->value] ?? throw new LogicException('There is no model catalog for this service.');

        return $this->container->make($catalog);
    }
}
