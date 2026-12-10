<?php

use App\Enums\AiService;
use App\Services\AiAssistant\Catalog\ApiKeySource;
use App\Services\AiAssistant\Catalog\OpenRouterUsageStats;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

const FAKE_USAGE_KEY = 'sk-or-FAKE-usage-key-0000';

function usageKeySource(?string $key): ApiKeySource
{
    return new class($key) implements ApiKeySource
    {
        public function __construct(private readonly ?string $key) {}

        public function keyFor(AiService $service): ?string
        {
            return $this->key;
        }
    };
}

function fakeModelsAndRankings(array $rankings, int $rankingsStatus = 200): void
{
    Http::fake([
        '*/models*' => Http::response(['data' => [
            ['id' => 'openai/gpt-4o', 'canonical_slug' => 'openai/gpt-4o-2024-05-13'],
            ['id' => 'anthropic/claude-sonnet', 'canonical_slug' => 'anthropic/claude-sonnet-20241022'],
            ['id' => 'x/other', 'canonical_slug' => 'x/other'],
        ], 'links' => ['next' => null], 'total_count' => 3]),
        '*/datasets/rankings-daily*' => Http::response($rankings, $rankingsStatus),
    ]);
}

function rankingRows(): array
{
    return ['data' => [
        ['date' => '2026-12-08', 'model_permaslug' => 'openai/gpt-4o-2024-05-13', 'total_tokens' => '100'],
        ['date' => '2026-12-08', 'model_permaslug' => 'anthropic/claude-sonnet-20241022', 'total_tokens' => '40'],
        ['date' => '2026-12-08', 'model_permaslug' => 'other', 'total_tokens' => '9999'],
        ['date' => '2026-12-09', 'model_permaslug' => 'openai/gpt-4o-2024-05-13', 'total_tokens' => '50'],
        ['date' => '2026-12-09', 'model_permaslug' => 'anthropic/claude-sonnet-20241022', 'total_tokens' => '70'],
    ], 'meta' => ['as_of' => '2026-12-10T02:00:00.000Z', 'start_date' => '2026-12-03', 'end_date' => '2026-12-09', 'version' => 'v1']];
}

beforeEach(fn () => Cache::flush());

it('gives the trend position from the top-weekly order, keyed by model id', function () {
    fakeModelsAndRankings(rankingRows());

    $stats = (new OpenRouterUsageStats(usageKeySource(FAKE_USAGE_KEY)))->get();

    expect($stats->trendRank)->toBe(['openai/gpt-4o' => 1, 'anthropic/claude-sonnet' => 2, 'x/other' => 3]);
    Http::assertSent(fn ($r) => str_contains($r->url(), '/models')
        && $r['sort'] === 'top-weekly' && $r['supported_parameters'] === 'tools');
});

it('sums the 7 days of tool-calling tokens per model, ignoring the other row', function () {
    fakeModelsAndRankings(rankingRows());

    $stats = (new OpenRouterUsageStats(usageKeySource(FAKE_USAGE_KEY)))->get();

    expect($stats->toolUsage7d)->toBe(['openai/gpt-4o' => 150, 'anthropic/claude-sonnet' => 110])
        ->and($stats->asOf)->toBe('2026-12-10T02:00:00.000Z')
        ->and($stats->unavailableReason)->toBeNull();
    Http::assertSent(fn ($r) => str_contains($r->url(), '/datasets/rankings-daily')
        && $r['modality'] === 'tool_calling' && $r['period'] === 'day'
        && $r->hasHeader('Authorization', 'Bearer '.FAKE_USAGE_KEY));
});

it('keeps every model of the daily lists: the week total is a minimum, never cut to a top', function () {
    $rows = [];
    foreach (range(1, 52) as $i) {
        $rows[] = ['date' => '2026-12-09', 'model_permaslug' => "v/m{$i}", 'total_tokens' => (string) (1000 - $i)];
    }
    fakeModelsAndRankings(['data' => $rows, 'meta' => ['as_of' => '2026-12-10T02:00:00.000Z']]);

    $usage = (new OpenRouterUsageStats(usageKeySource(FAKE_USAGE_KEY)))->get()->toolUsage7d;

    expect($usage)->toHaveCount(52)->toHaveKey('v/m52');
});

it('does not serve the cached figures once the key is gone', function () {
    fakeModelsAndRankings(rankingRows());
    (new OpenRouterUsageStats(usageKeySource(FAKE_USAGE_KEY)))->get();

    $stats = (new OpenRouterUsageStats(usageKeySource(null)))->get();

    expect($stats->toolUsage7d)->toBe([])->and($stats->unavailableReason)->toBe('no_key');
});

it('says the usage is unavailable when the trend list does not answer', function () {
    Http::fake([
        '*/models*' => Http::response(['error' => 'x'], 503),
        '*/datasets/rankings-daily*' => Http::response(rankingRows()),
    ]);

    $stats = (new OpenRouterUsageStats(usageKeySource(FAKE_USAGE_KEY)))->get();

    expect($stats->unavailableReason)->toBe('unavailable')->and($stats->toolUsage7d)->toBe([]);
});

it('returns an empty usage with a fixed reason and no request when there is no key', function () {
    fakeModelsAndRankings(rankingRows());

    $stats = (new OpenRouterUsageStats(usageKeySource(null)))->get();

    expect($stats->toolUsage7d)->toBe([])->and($stats->unavailableReason)->toBe('no_key')->and($stats->asOf)->toBeNull();
    Http::assertNotSent(fn ($r) => str_contains($r->url(), 'rankings-daily'));
});

it('returns an empty usage with a fixed reason when the ranking does not answer, and keeps the trend', function () {
    fakeModelsAndRankings(['error' => 'x'], 503);

    $stats = (new OpenRouterUsageStats(usageKeySource(FAKE_USAGE_KEY)))->get();

    expect($stats->toolUsage7d)->toBe([])->and($stats->unavailableReason)->toBe('unavailable')
        ->and($stats->trendRank)->toHaveCount(3);
    expect(json_encode($stats->toArray()))->not->toContain(FAKE_USAGE_KEY);
});

it('caches the result for the day and does not cache a failure', function () {
    fakeModelsAndRankings(rankingRows());
    $service = new OpenRouterUsageStats(usageKeySource(FAKE_USAGE_KEY));
    $service->get();
    $service->get();
    Http::assertSentCount(2);

    Cache::flush();
    fakeModelsAndRankings(['error' => 'x'], 503);
    $service->get();
    fakeModelsAndRankings(rankingRows());
    expect($service->get()->toolUsage7d)->not->toBe([]);
});
