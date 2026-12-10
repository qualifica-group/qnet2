<?php

declare(strict_types=1);

namespace App\Services\AiAssistant\Catalog;

use App\Enums\AiService;

/**
 * The providers that serve one model on OpenRouter (spec 0456, "Fornitori del modello"), filtered by the data
 * collection criteria already set. OpenRouter publishes no per-endpoint data policy, only the zero-retention
 * list: it is used when the criteria ask for zdr or `data_collection: deny` (the safe subset, never a provider the
 * routing would refuse). With `require_parameters` OpenRouter drops every provider that lacks a parameter the request
 * carries, so the list keeps only the providers that declare all of them (the reasoning only for a position with a
 * level). Latency and tokens per second are the p50 of the last 30 minutes, given only with a key.
 */
final class OpenRouterProviderList
{
    private const string TOOLS_PARAMETER = 'tools';

    /** The parameters of the agent request beyond the tools (`OpenRouterAgentClient::payload`); the reasoning is added by the level. */
    private const array SENT_PARAMETERS = ['parallel_tool_calls', 'max_tokens'];

    private const string REASONING_PARAMETER = 'reasoning';

    private const string DATA_COLLECTION_DENY = 'deny';

    public function __construct(private readonly ApiKeySource $keys) {}

    /**
     * @throws ModelCatalogUnavailableException
     */
    public function forModel(string $modelId, bool $zdr, string $dataCollection, bool $requireParameters = false, ?string $reasoningEffort = null): ProviderListing
    {
        $required = [self::TOOLS_PARAMETER];
        if ($requireParameters) {
            $required = [...$required, ...self::SENT_PARAMETERS, ...($reasoningEffort === null ? [] : [self::REASONING_PARAMETER])];
        }

        $key = $this->keys->keyFor(AiService::OpenRouter);
        $zdrTags = $zdr || $dataCollection === self::DATA_COLLECTION_DENY ? $this->zdrTags($modelId, $key) : null;

        $providers = [];
        foreach ($this->list($this->get('/models/'.$modelId.'/endpoints', $key)['data']['endpoints'] ?? null) as $endpoint) {
            $tag = is_array($endpoint) ? ($endpoint['tag'] ?? null) : null;
            if (! is_string($tag) || ! is_array($endpoint['supported_parameters'] ?? null) || array_diff($required, $endpoint['supported_parameters']) !== []
                || ($zdrTags !== null && ! in_array($tag, $zdrTags, true))) {
                continue;
            }
            // `zdr` is true only when the list was filtered by the zero-retention endpoints
            $providers[] = $this->descriptor($endpoint, $tag, $zdrTags !== null);
        }

        return new ProviderListing($providers, $this->speedStatus($key, $providers));
    }

    /**
     * @param  array<string, mixed>  $endpoint
     */
    private function descriptor(array $endpoint, string $tag, bool $zdr): ModelProviderDescriptor
    {
        $latency = $this->median($endpoint['latency_last_30m'] ?? null);
        $pricing = is_array($endpoint['pricing'] ?? null) ? $endpoint['pricing'] : [];

        return new ModelProviderDescriptor(
            name: (string) ($endpoint['provider_name'] ?? $tag),
            tag: $tag,
            latencyMs: $latency === null ? null : (int) round($latency),
            throughputTps: $this->median($endpoint['throughput_last_30m'] ?? null),
            uptimePct: is_numeric($endpoint['uptime_last_30m'] ?? null) ? (float) $endpoint['uptime_last_30m'] : null,
            quantization: is_string($endpoint['quantization'] ?? null) ? $endpoint['quantization'] : null,
            zdr: $zdr,
            prices: new ModelPrices(
                input: OpenRouterModelMapper::perMillion($pricing['prompt'] ?? null),
                output: OpenRouterModelMapper::perMillion($pricing['completion'] ?? null),
                cacheRead: OpenRouterModelMapper::perMillion($pricing['input_cache_read'] ?? null),
                cacheWrite: OpenRouterModelMapper::perMillion($pricing['input_cache_write'] ?? null),
            ),
        );
    }

    /**
     * @param  list<ModelProviderDescriptor>  $providers
     */
    private function speedStatus(?string $key, array $providers): ProviderSpeedStatus
    {
        if (blank($key)) {
            return ProviderSpeedStatus::NoKey;
        }

        foreach ($providers as $provider) {
            if ($provider->latencyMs !== null && $provider->throughputTps !== null) {
                return ProviderSpeedStatus::Available;
            }
        }

        return ProviderSpeedStatus::Unavailable;
    }

    /**
     * @return list<string>
     */
    private function zdrTags(string $modelId, ?string $key): array
    {
        $tags = [];
        foreach ($this->list($this->get('/endpoints/zdr', $key)['data'] ?? null) as $endpoint) {
            if (is_array($endpoint) && ($endpoint['model_id'] ?? null) === $modelId
                && ($endpoint['safety_retention'] ?? null) === false && is_string($endpoint['tag'] ?? null)) {
                $tags[] = $endpoint['tag'];
            }
        }

        return $tags;
    }

    /** @return list<mixed>|array<array-key, mixed> */
    private function list(mixed $value): array
    {
        return is_array($value) ? $value : [];
    }

    /** OpenRouter gives percentiles ({p50, ...}) only to callers with a key; a bare number counts as the median. */
    private function median(mixed $value): ?float
    {
        $p50 = is_array($value) ? ($value['p50'] ?? null) : $value;

        return is_numeric($p50) ? (float) $p50 : null;
    }

    /**
     * @return array<string, mixed>
     */
    private function get(string $path, ?string $key): array
    {
        return OpenRouterHttp::get($path, key: $key) ?? throw new ModelCatalogUnavailableException;
    }
}
