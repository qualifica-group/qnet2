<?php

declare(strict_types=1);

namespace App\Services\AiAssistant\Settings;

use App\Enums\AiService;
use App\Services\AiAssistant\Catalog\ApiKeySource;
use App\Services\AiAssistant\Catalog\ModelCatalog;
use App\Services\AiAssistant\Catalog\ModelDescriptor;
use App\Services\AiAssistant\Catalog\OpenRouterHttp;
use App\Services\AiAssistant\Catalog\OpenRouterModelMapper;
use App\Services\AiAssistant\Costs\AiMoney;
use App\Services\AiAssistant\Costs\AiPriceCeiling;
use Illuminate\Support\Facades\Cache;

/**
 * Read-only view of OpenRouter for the settings page (spec 0433, 0456): the models the
 * assistant may use (tools and text out) as descriptors. The browser never talks to
 * OpenRouter; answers are cached for a few minutes. Prices are exposed in dollars per million tokens.
 */
class OpenRouterCatalog implements ModelCatalog
{
    private const string TOOLS_PARAMETER = 'tools';

    private const string REASONING_PARAMETER = 'reasoning';

    public function __construct(private readonly ApiKeySource $keys) {}

    /**
     * The whole list of models with tool calling and text out, newest first, as descriptors.
     *
     * @return list<ModelDescriptor>
     *
     * @throws OpenRouterCatalogUnavailableException
     */
    public function models(): array
    {
        // The cache holds arrays: cache.serializable_classes is false, an object would come back incomplete
        $rows = $this->cached('descriptors', fn (): array => array_map(
            fn (ModelDescriptor $model): array => $model->toArray(),
            (new OpenRouterModelMapper)->map($this->data('/models', ['supported_parameters' => self::TOOLS_PARAMETER])),
        ));

        return array_map(ModelDescriptor::fromArray(...), $rows);
    }

    public function service(): AiService
    {
        return AiService::OpenRouter;
    }

    public function find(string $modelId): ?ModelDescriptor
    {
        foreach ($this->models() as $model) {
            if ($model->id === $modelId) {
                return $model;
            }
        }

        return null;
    }

    /**
     * Whether the model declares `reasoning` among its supported parameters. Unknown (OpenRouter
     * down) counts as no: the request then simply carries no reasoning limit.
     */
    public function supportsReasoning(string $modelId): bool
    {
        try {
            $ids = $this->cached('reasoning-models', function (): array {
                $ids = [];
                foreach ($this->data('/models', ['supported_parameters' => self::REASONING_PARAMETER]) as $model) {
                    if (is_array($model) && is_string($model['id'] ?? null) && is_array($model['supported_parameters'] ?? null) && in_array(self::REASONING_PARAMETER, $model['supported_parameters'], true)) {
                        $ids[] = $model['id'];
                    }
                }

                return $ids;
            });
        } catch (OpenRouterCatalogUnavailableException) {
            return false;
        }

        return in_array($modelId, $ids, true);
    }

    /**
     * Context window of a model in tokens, or null when OpenRouter does not list it or gives no size.
     *
     * @throws OpenRouterCatalogUnavailableException
     */
    public function contextWindow(string $modelId): ?int
    {
        $length = $this->find($modelId)?->contextLength;

        return $length > 0 ? $length : null;
    }

    public function has(string $modelId): bool
    {
        return $this->find($modelId) !== null;
    }

    /**
     * The dearest price, field by field, among the endpoints of a model that support tools (and,
     * with $zdrOnly, retain no prompt): the ceiling the cost reservation and `provider.max_price`
     * use (spec 0433, D-7). Dollars per token and per request, not per million.
     *
     * @throws OpenRouterCatalogUnavailableException when OpenRouter lists no usable endpoint
     */
    public function priceCeiling(string $modelId, bool $zdrOnly): AiPriceCeiling
    {
        $prices = $this->cached('ceiling:'.$modelId.':'.(int) $zdrOnly, function () use ($modelId, $zdrOnly): array {
            $zdrTags = $zdrOnly ? $this->zdrTags($modelId) : null;
            $ceiling = ['prompt' => null, 'completion' => null, 'request' => '0'];

            foreach ($this->toolEndpoints($modelId) as $endpoint) {
                $pricing = $endpoint['pricing'] ?? null;
                // A negative price ("-1" on routers with a variable price) cannot bound a cost: the endpoint is left out.
                if (! is_array($pricing) || AiMoney::fromNonNegative($pricing['prompt'] ?? null) === null || AiMoney::fromNonNegative($pricing['completion'] ?? null) === null
                    || ($zdrTags !== null && ! in_array($endpoint['tag'] ?? null, $zdrTags, true))) {
                    continue;
                }
                foreach (['prompt', 'completion', 'request'] as $field) {
                    $price = AiMoney::from($pricing[$field] ?? 0);
                    $ceiling[$field] = $ceiling[$field] === null ? $price : AiMoney::max($ceiling[$field], $price);
                }
            }

            if ($ceiling['prompt'] === null) {
                throw new OpenRouterCatalogUnavailableException;
            }

            return $ceiling;
        });

        return new AiPriceCeiling($prices['prompt'], $prices['completion'], $prices['request']);
    }

    /**
     * The endpoints OpenRouter lists for a model that support tool calling.
     *
     * @return list<array<string, mixed>>
     */
    private function toolEndpoints(string $modelId): array
    {
        $endpoints = [];

        foreach ($this->get('/models/'.$modelId.'/endpoints')['data']['endpoints'] ?? [] as $endpoint) {
            if (is_array($endpoint) && in_array(self::TOOLS_PARAMETER, $endpoint['supported_parameters'] ?? [], true)) {
                $endpoints[] = $endpoint;
            }
        }

        return $endpoints;
    }

    /**
     * Tags of the endpoints of a model that retain no prompt (Safety Retention excluded).
     *
     * @return list<string>
     */
    private function zdrTags(string $modelId): array
    {
        $body = $this->get('/endpoints/zdr');

        $tags = [];
        foreach ($body['data'] ?? [] as $endpoint) {
            if (is_array($endpoint) && ($endpoint['model_id'] ?? null) === $modelId
                && ($endpoint['safety_retention'] ?? false) === false && is_string($endpoint['tag'] ?? null)) {
                $tags[] = $endpoint['tag'];
            }
        }

        return $tags;
    }

    /**
     * The `data` list of an answer; an answer without a list is no answer.
     *
     * @param  array<string, string>  $query
     * @return list<mixed>
     *
     * @throws OpenRouterCatalogUnavailableException
     */
    private function data(string $path, array $query): array
    {
        $data = $this->get($path, $query)['data'] ?? null;

        return is_array($data) ? array_values($data) : throw new OpenRouterCatalogUnavailableException;
    }

    /**
     * @param  array<string, string>  $query
     * @return array<string, mixed>
     */
    private function get(string $path, array $query = []): array
    {
        // The key only unlocks speed and latency; the lists are public.
        return OpenRouterHttp::get($path, $query, $this->keys->keyFor(AiService::OpenRouter)) ?? throw new OpenRouterCatalogUnavailableException;
    }

    /**
     * @template T
     *
     * @param  callable(): T  $resolver
     * @return T
     */
    private function cached(string $key, callable $resolver): mixed
    {
        return Cache::remember(
            'ai-assistant:catalog:'.$key,
            (int) config('ai-assistant.settings.models_cache_seconds'),
            $resolver,
        );
    }
}
