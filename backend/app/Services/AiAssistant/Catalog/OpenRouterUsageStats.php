<?php

declare(strict_types=1);

namespace App\Services\AiAssistant\Catalog;

use App\Enums\AiService;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

/**
 * Usage figures of OpenRouter (spec «migliorie dell'assistente AI», stories 20-21). Trend: position in
 * `/models?sort=top-weekly`. Tool-calling usage: `/datasets/rankings-daily` (CC BY 4.0, 30 req/min and
 * 500 req/day per key, hence one fetch per day), tokens summed over the last 7 completed UTC days.
 * A failure never throws: the usage comes back empty with a fixed reason and is not cached.
 */
final class OpenRouterUsageStats
{
    public const REASON_NO_KEY = 'no_key';

    public const REASON_UNAVAILABLE = 'unavailable';

    private const CACHE_KEY = 'ai-assistant:openrouter-usage-stats';

    private const CACHE_SECONDS = 86400;

    private const WINDOW_DAYS = 7;

    private const TOP_MODELS = 50;

    private const OTHER_ROW = 'other';

    public function __construct(private readonly ApiKeySource $keys) {}

    public function get(): OpenRouterUsageSnapshot
    {
        // Step 1: a day-old complete result is served as is
        $cached = Cache::get(self::CACHE_KEY);
        if ($cached instanceof OpenRouterUsageSnapshot) {
            return $cached;
        }

        // Step 2: trend and usage, each failing on its own
        $key = $this->keys->keyFor(AiService::OpenRouter);
        $trend = $this->fetchTrend($key);
        $usage = $key === null ? null : $this->fetchUsage($key);

        // Step 3: only a complete result is cached
        $snapshot = new OpenRouterUsageSnapshot(
            $trend['rank'] ?? [],
            $this->byModelId($usage['tokens'] ?? [], $trend['ids'] ?? []),
            $usage['as_of'] ?? null,
            $key === null ? self::REASON_NO_KEY : ($usage === null ? self::REASON_UNAVAILABLE : null),
        );
        if ($trend !== null && $usage !== null) {
            Cache::put(self::CACHE_KEY, $snapshot, self::CACHE_SECONDS);
        }

        return $snapshot;
    }

    /**
     * @return array{rank: array<string, int>, ids: array<string, string>}|null
     */
    private function fetchTrend(?string $key): ?array
    {
        $body = $this->getJson('/models', ['sort' => 'top-weekly', 'supported_parameters' => 'tools'], $key);
        if (! is_array($body['data'] ?? null)) {
            return null;
        }

        $rank = [];
        $ids = [];
        foreach (array_values($body['data']) as $position => $model) {
            if (is_string($model['id'] ?? null)) {
                $rank[$model['id']] = $position + 1;
                $ids[$model['canonical_slug'] ?? $model['id']] = $model['id'];
            }
        }

        return ['rank' => $rank, 'ids' => $ids];
    }

    /**
     * @return array{tokens: array<string, int>, as_of: ?string}|null
     */
    private function fetchUsage(string $key): ?array
    {
        $end = Carbon::now('UTC')->subDay();
        $body = $this->getJson('/datasets/rankings-daily', [
            'modality' => 'tool_calling',
            'period' => 'day',
            'start_date' => $end->copy()->subDays(self::WINDOW_DAYS - 1)->toDateString(),
            'end_date' => $end->toDateString(),
        ], $key);
        if (! is_array($body['data'] ?? null)) {
            return null;
        }

        $sums = [];
        foreach ($body['data'] as $row) {
            $slug = $row['model_permaslug'] ?? null;
            if (is_string($slug) && $slug !== self::OTHER_ROW) {
                $sums[$slug] = ($sums[$slug] ?? 0) + (int) ($row['total_tokens'] ?? 0);
            }
        }
        arsort($sums);

        $asOf = $body['meta']['as_of'] ?? null;

        return ['tokens' => array_slice($sums, 0, self::TOP_MODELS, true), 'as_of' => is_string($asOf) ? $asOf : null];
    }

    /**
     * The ranking names dated slugs (`openai/gpt-4o-2024-05-13`); the catalog knows them as `canonical_slug`.
     *
     * @param  array<string, int>  $tokens
     * @param  array<string, string>  $ids  canonical slug => model id
     * @return array<string, int>
     */
    private function byModelId(array $tokens, array $ids): array
    {
        $byId = [];
        foreach ($tokens as $slug => $total) {
            $byId[$ids[$slug] ?? $slug] = $total;
        }

        return $byId;
    }

    /**
     * @param  array<string, string>  $query
     * @return array<string, mixed>|null
     */
    private function getJson(string $path, array $query, ?string $key): ?array
    {
        try {
            $response = $this->client($key)->get(config('ai-assistant.openrouter.base_url').$path, $query);
        } catch (ConnectionException) {
            return null;
        }

        return $response->successful() && is_array($response->json()) ? $response->json() : null;
    }

    private function client(?string $key): PendingRequest
    {
        $request = Http::acceptJson()->timeout((int) config('ai-assistant.settings.catalog_timeout_seconds'));

        return $key === null ? $request : $request->withToken($key);
    }
}
