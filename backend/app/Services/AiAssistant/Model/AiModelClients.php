<?php

declare(strict_types=1);

namespace App\Services\AiAssistant\Model;

use App\Enums\AiService;
use App\Services\AiAssistant\Agent\OpenRouterAgentClient;
use App\Services\AiAssistant\Anthropic\AnthropicModelClient;
use App\Services\AiAssistant\OpenAi\OpenAiResponsesClient;
use Illuminate\Contracts\Container\Container;
use LogicException;

/**
 * The adapter of each service (spec 0456): the turn asks for the one of the service in force and never
 * names an adapter. A service gets its row when its adapter exists.
 */
final class AiModelClients
{
    /** @var array<string, class-string<AiModelClient>> */
    private const array ADAPTERS = [
        'openrouter' => OpenRouterAgentClient::class,
        'anthropic' => AnthropicModelClient::class,
        'openai' => OpenAiResponsesClient::class,
    ];

    public function __construct(private readonly Container $container) {}

    public function for(AiService $service): AiModelClient
    {
        $adapter = self::ADAPTERS[$service->value] ?? throw new LogicException('There is no model adapter for this service.');

        return $this->container->make($adapter);
    }
}
