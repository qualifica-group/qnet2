<?php

declare(strict_types=1);

namespace App\Services\AiAssistant\Catalog;

use App\Enums\AiService;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;

/**
 * The providers that serve one model on OpenRouter (spec 0456, "Fornitori del modello"), filtered by the data
 * collection criteria already set. OpenRouter publishes no per-endpoint data policy, only the zero-retention
 * list: it is used when the criteria ask for zdr or `data_collection: deny` (the safe subset, never a provider the
 * routing would refuse). Latency and tokens per second are the p50 of the last 30 minutes, given only with a key.
 */
final class OpenRouterProviderList
{
    private const string TOOLS_PARAMETER = 'tools';

    private const string DATA_COLLECTION_DENY = 'deny';

    private const int TOKENS_PER_MILLION = 1_000_000;

    public function __construct(private readonly ApiKeySource $keys) {}

    /**
     * @throws ModelCatalogUnavailableException
     */
    public function forModel(string $modelId, bool $zdr, string $dataCollection): ProviderListing
    {
        $key = $this->keys->keyFor(AiService::OpenRouter);
        $zdrTags = $zdr || $dataCollection === self::DATA_COLLECTION_DENY ? $this->zdrTags($modelId, $key) : null;

        $providers = [];
        foreach ($this->get('/models/'.$modelId.'/endpoints', $key)['data']['endpoints'] ?? [] as $endpoint) {
            $tag = is_array($endpoint) ? ($endpoint['tag'] ?? null) : null;
            if (! is_string($tag) || ! in_array(self::TOOLS_PARAMETER, $endpoint['supported_parameters'] ?? [], true)
                || ($zdrTags !== null && ! in_array($tag, $zdrTags, true))) {
                continue;
            }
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
                input: $this->perMillion($pricing['prompt'] ?? null),
                output: $this->perMillion($pricing['completion'] ?? null),
                cacheRead: $this->perMillion($pricing['input_cache_read'] ?? null),
                cacheWrite: $this->perMillion($pricing['input_cache_write'] ?? null),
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
        foreach ($this->get('/endpoints/zdr', $key)['data'] ?? [] as $endpoint) {
            if (is_array($endpoint) && ($endpoint['model_id'] ?? null) === $modelId
                && ($endpoint['safety_retention'] ?? false) === false && is_string($endpoint['tag'] ?? null)) {
                $tags[] = $endpoint['tag'];
            }
        }

        return $tags;
    }

    /** OpenRouter gives percentiles ({p50, ...}) only to callers with a key; null otherwise. */
    private function median(mixed $value): ?float
    {
        $p50 = is_array($value) ? ($value['p50'] ?? null) : null;

        return is_numeric($p50) ? (float) $p50 : null;
    }

    private function perMillion(mixed $perToken): ?string
    {
        if (! is_numeric($perToken)) {
            return null;
        }

        $value = rtrim(rtrim(sprintf('%.6F', (float) $perToken * self::TOKENS_PER_MILLION), '0'), '.');

        return $value === '' ? '0' : $value;
    }

    /**
     * @return array<string, mixed>
     */
    private function get(string $path, ?string $key): array
    {
        try {
            $response = $this->client($key)->get(config('ai-assistant.openrouter.base_url').$path);
        } catch (ConnectionException) {
            throw new ModelCatalogUnavailableException;
        }

        $body = $response->successful() ? $response->json() : null;

        if (! is_array($body)) {
            throw new ModelCatalogUnavailableException;
        }

        return $body;
    }

    private function client(?string $key): PendingRequest
    {
        $request = Http::acceptJson()
            ->timeout((int) config('ai-assistant.settings.catalog_timeout_seconds'))
            ->withoutRedirecting();

        return filled($key) ? $request->withToken($key) : $request;
    }
}
