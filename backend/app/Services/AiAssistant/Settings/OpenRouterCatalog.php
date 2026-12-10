<?php

declare(strict_types=1);

namespace App\Services\AiAssistant\Settings;

use App\Enums\AiService;
use App\Services\AiAssistant\Catalog\ApiKeySource;
use App\Services\AiAssistant\Catalog\ModelCatalog;
use App\Services\AiAssistant\Catalog\ModelDescriptor;
use App\Services\AiAssistant\Catalog\OpenRouterModelMapper;
use App\Services\AiAssistant\Costs\AiMoney;
use App\Services\AiAssistant\Costs\AiPriceCeiling;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

/**
 * Read-only view of OpenRouter for the settings page (spec 0433, 0456): the models the
 * assistant may use (tools and text out) as descriptors and, for one model, the
 * providers that keep no data. The browser never talks to OpenRouter; answers
 * are cached for a few minutes. Prices are exposed in dollars per million tokens.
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
        return $this->cached('descriptors', fn (): array => (new OpenRouterModelMapper)->map(
            $this->get('/models', ['supported_parameters' => self::TOOLS_PARAMETER])['data'] ?? [],
        ));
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
                foreach ($this->get('/models', ['supported_parameters' => self::REASONING_PARAMETER])['data'] ?? [] as $model) {
                    if (is_array($model) && is_string($model['id'] ?? null) && in_array(self::REASONING_PARAMETER, $model['supported_parameters'] ?? [], true)) {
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
     * Providers of one model that support tools and keep no data (zero retention).
     * Speed and latency are null when OpenRouter does not publish them.
     *
     * @return list<array{name: string, tag: string, zdr: bool, uptime_pct: float|null, throughput_tps: float|null, latency_ms: float|null, pricing: array{prompt: string|null, completion: string|null, input_cache_read: string|null}}>
     */
    public function providers(string $modelId): array
    {
        return $this->cached('providers:'.$modelId, function () use ($modelId): array {
            $zdrTags = $this->zdrTags($modelId);

            $providers = [];
            foreach ($this->toolEndpoints($modelId) as $endpoint) {
                $tag = $endpoint['tag'] ?? null;
                if (! is_string($tag) || ! in_array($tag, $zdrTags, true)) {
                    continue;
                }
                $providers[] = [
                    'name' => (string) ($endpoint['provider_name'] ?? $tag),
                    'tag' => $tag,
                    'zdr' => true,
                    'uptime_pct' => $this->number($endpoint['uptime_last_30m'] ?? null),
                    'throughput_tps' => $this->median($endpoint['throughput_last_30m'] ?? null),
                    'latency_ms' => $this->median($endpoint['latency_last_30m'] ?? null),
                    'pricing' => array_diff_key($this->pricing($endpoint['pricing'] ?? []), ['request' => 1]),
                ];
            }

            return $providers;
        });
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
     * @param  array<string, mixed>  $pricing  dollars per token, as strings
     * @return array{prompt: string|null, completion: string|null, input_cache_read: string|null, request: string|null}
     */
    private function pricing(mixed $pricing): array
    {
        $pricing = is_array($pricing) ? $pricing : [];

        return [
            'prompt' => OpenRouterModelMapper::perMillion($pricing['prompt'] ?? null),
            'completion' => OpenRouterModelMapper::perMillion($pricing['completion'] ?? null),
            'input_cache_read' => OpenRouterModelMapper::perMillion($pricing['input_cache_read'] ?? null),
            // Dollars per request, not per token: passed through unchanged.
            'request' => isset($pricing['request']) && (float) $pricing['request'] > 0 ? (string) $pricing['request'] : null,
        ];
    }

    private function number(mixed $value): ?float
    {
        return is_numeric($value) ? (float) $value : null;
    }

    /** OpenRouter gives percentiles ({p50, ...}) only to callers with a key; a plain number is accepted too. */
    private function median(mixed $value): ?float
    {
        return $this->number(is_array($value) ? ($value['p50'] ?? null) : $value);
    }

    /**
     * @param  array<string, string>  $query
     * @return array<string, mixed>
     */
    private function get(string $path, array $query = []): array
    {
        try {
            $response = $this->client()->get(config('ai-assistant.openrouter.base_url').$path, $query);
        } catch (ConnectionException) {
            throw new OpenRouterCatalogUnavailableException;
        }

        $body = $response->successful() ? $response->json() : null;

        if (! is_array($body)) {
            throw new OpenRouterCatalogUnavailableException;
        }

        return $body;
    }

    private function client(): PendingRequest
    {
        $request = Http::acceptJson()
            ->timeout((int) config('ai-assistant.settings.catalog_timeout_seconds'))
            ->withoutRedirecting();
        $key = $this->keys->keyFor(AiService::OpenRouter);

        // The key only unlocks speed and latency; the lists are public.
        return filled($key) ? $request->withToken($key) : $request;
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
