<?php

use App\Enums\AiService;
use App\Models\AiServiceCredential;
use App\Models\User;
use App\Services\AiAssistant\Catalog\ModelCatalog;
use App\Services\AiAssistant\Catalog\ModelCatalogUnavailableException;
use App\Services\AiAssistant\Catalog\ModelInput;
use App\Services\AiAssistant\Catalog\ModelOutput;
use App\Services\AiAssistant\Settings\OpenRouterCatalog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Laravel\Sanctum\Sanctum;

uses(RefreshDatabase::class);

const ORC_KEY = 'sk-or-fake-descriptor-key-2222';

/** A model as the live OpenRouter list returns it (shape of the saved snapshot), with overrides. */
function orc_model(string $id, string $name, array $overrides = []): array
{
    return array_replace_recursive([
        'id' => $id,
        'name' => $name,
        'created' => 1794253781,
        'context_length' => 1000000,
        'architecture' => ['input_modalities' => ['text'], 'output_modalities' => ['text']],
        'pricing' => ['prompt' => '0.000008', 'completion' => '0.00004'],
        'top_provider' => ['context_length' => 1000000, 'max_completion_tokens' => 128000],
        'supported_parameters' => ['tools', 'max_tokens'],
    ], $overrides);
}

function orc_body(): array
{
    return ['data' => [
        orc_model('anthropic/claude-fable-5.2', 'Anthropic: Claude Fable 5.2', [
            'architecture' => ['input_modalities' => ['text', 'image', 'file', 'video']],
            'pricing' => ['input_cache_read' => '0.0000002', 'input_cache_write' => '0.00001', 'internal_reasoning' => '0.00004'],
            'reasoning' => ['mandatory' => true, 'supported_efforts' => ['max', 'high', 'low'], 'default_effort' => 'high'],
        ]),
        orc_model('anthropic/claude-old', 'Anthropic: Claude Old', ['created' => 1700000000, 'top_provider' => ['max_completion_tokens' => null]]),
        orc_model('amazon/nova', 'Amazon: Nova', ['created' => 1750000000]),
        orc_model('amazon/ergo', 'Amazon Ergo', ['created' => 1760000000, 'architecture' => ['input_modalities' => ['text', 'audio']]]),
        orc_model('acme/router', 'Acme Router', ['created' => null, 'pricing' => ['prompt' => '-1', 'completion' => '-1']]),
        orc_model('acme/no-tools', 'Acme: No Tools', ['supported_parameters' => ['max_tokens']]),
        orc_model('acme/image-out', 'Acme: Image Out', ['architecture' => ['output_modalities' => ['text', 'image']]]),
        orc_model('acme/image-only', 'Acme: Image Only', ['architecture' => ['output_modalities' => ['image']]]),
    ]];
}

function orc_fake(): void
{
    Cache::flush();
    config()->set('ai-assistant.openrouter.base_url', 'https://openrouter.test/api/v1');
    // The key of the service is the saved credential (spec 0456), not the configuration.
    AiServiceCredential::query()->updateOrCreate(['service' => 'openrouter'], ['api_key' => ORC_KEY]);
    Http::fake([
        'openrouter.test/api/v1/models*' => Http::response(orc_body()),
        'openrouter.test/api/v1/datasets/rankings-daily*' => Http::response(orc_rankings()),
    ]);
}

/** Tool-calling tokens per day as the ranking dataset gives them; the "other" row is the long tail. */
function orc_rankings(): array
{
    return ['data' => [
        ['date' => '2026-12-08', 'model_permaslug' => 'anthropic/claude-fable-5.2', 'total_tokens' => '1000'],
        ['date' => '2026-12-09', 'model_permaslug' => 'anthropic/claude-fable-5.2', 'total_tokens' => '500'],
        ['date' => '2026-12-09', 'model_permaslug' => 'amazon/nova', 'total_tokens' => '70'],
        ['date' => '2026-12-09', 'model_permaslug' => 'other', 'total_tokens' => '99999'],
    ], 'meta' => ['as_of' => '2026-12-10T02:00:00.000Z']];
}

/** OpenRouter at another host answers 500 and echoes the key: an earlier fake of the same host would win. */
function orc_fake_failure(): void
{
    Cache::flush();
    config()->set('ai-assistant.openrouter.base_url', 'https://down.test/api/v1');
    Http::fake(['down.test/*' => Http::response('upstream said '.ORC_KEY, 500)]);
}

beforeEach(fn () => orc_fake());

it('is the catalog of the OpenRouter service', function () {
    $catalog = app(OpenRouterCatalog::class);

    expect($catalog)->toBeInstanceOf(ModelCatalog::class)->and($catalog->service())->toBe(AiService::OpenRouter);
});

it('lists the models that call tools and have text among their outputs, newest first, whole list in one request', function () {
    $models = app(OpenRouterCatalog::class)->models();

    expect(array_map(fn ($m) => $m->id, $models))
        ->toBe(['anthropic/claude-fable-5.2', 'acme/image-out', 'amazon/ergo', 'amazon/nova', 'anthropic/claude-old', 'acme/router']);
    Http::assertSentCount(1);
    Http::assertSent(fn (Request $r) => $r->hasHeader('Authorization', 'Bearer '.ORC_KEY));
});

it('normalizes name without family, date, context, output, inputs, reasoning and prices per million', function () {
    $fable = app(OpenRouterCatalog::class)->find('anthropic/claude-fable-5.2');

    expect($fable->name)->toBe('Claude Fable 5.2')
        ->and($fable->family)->toBe('Anthropic')
        ->and($fable->releasedAt)->toBe('2026-11-09T19:49:41+00:00')
        ->and($fable->contextLength)->toBe(1000000)
        ->and($fable->maxOutputTokens)->toBe(128000)
        ->and($fable->inputs)->toBe([ModelInput::Text, ModelInput::Document, ModelInput::Image])
        ->and($fable->reasoningLevels)->toBe(['max', 'high', 'low'])
        ->and($fable->reasoningDefault)->toBe('high')
        ->and($fable->reasoningRequired)->toBeTrue()
        ->and($fable->supportsTools)->toBeTrue()
        ->and($fable->prices->toArray())->toBe(['input' => '8', 'output' => '40', 'cache_read' => '0.2', 'cache_write' => '10', 'reasoning' => '40']);
});

it('carries the output modalities of each model', function () {
    $catalog = app(OpenRouterCatalog::class);

    expect($catalog->find('acme/image-out')->outputs)->toBe([ModelOutput::Text, ModelOutput::Image])
        ->and($catalog->find('amazon/nova')->outputs)->toBe([ModelOutput::Text])
        ->and($catalog->find('acme/image-only'))->toBeNull()
        ->and($catalog->find('acme/no-tools'))->toBeNull();
});

it('leaves out a model whose list entry states no output modalities at all', function () {
    $silent = orc_model('acme/silent', 'Acme: Silent');
    unset($silent['architecture']['output_modalities']);
    $body = orc_body();
    $body['data'][] = $silent;
    Cache::flush();
    Http::fake(['openrouter.test/api/v1/models*' => Http::response($body)]);

    $catalog = app(OpenRouterCatalog::class);

    expect($silent['architecture'])->not->toHaveKey('output_modalities')
        ->and($catalog->find('acme/silent'))->toBeNull()
        ->and($catalog->find('amazon/nova')->outputs)->toBe([ModelOutput::Text]);
});

it('gives defaults for what the list does not state', function () {
    $old = app(OpenRouterCatalog::class)->find('anthropic/claude-old');
    $router = app(OpenRouterCatalog::class)->find('acme/router');

    expect($old->maxOutputTokens)->toBeNull()
        ->and($old->reasoningLevels)->toBe([])->and($old->reasoningDefault)->toBeNull()->and($old->reasoningRequired)->toBeFalse()
        ->and($router->releasedAt)->toBeNull()
        ->and($router->prices->toArray())->toBe(['input' => null, 'output' => null, 'cache_read' => null, 'cache_write' => null, 'reasoning' => null]);
});

it('takes the family of a model without prefix from the other models of its author', function () {
    $ergo = app(OpenRouterCatalog::class)->find('amazon/ergo');
    $router = app(OpenRouterCatalog::class)->find('acme/router');

    expect($ergo->family)->toBe('Amazon')->and($ergo->name)->toBe('Ergo')->and($ergo->inputs)->toBe([ModelInput::Text, ModelInput::Audio])
        ->and($router->family)->toBe('Acme')->and($router->name)->toBe('Router');
});

it('finds no model that is not listed, and answers the context window and membership as before', function () {
    $catalog = app(OpenRouterCatalog::class);

    expect($catalog->find('acme/no-tools'))->toBeNull()
        ->and($catalog->has('anthropic/claude-fable-5.2'))->toBeTrue()->and($catalog->has('acme/no-tools'))->toBeFalse()
        ->and($catalog->contextWindow('anthropic/claude-fable-5.2'))->toBe(1000000)
        ->and($catalog->contextWindow('acme/no-tools'))->toBeNull();
});

it('throws the contract exception without leaking the key when OpenRouter fails', function () {
    Cache::flush();
    orc_fake_failure();

    expect(fn () => app(OpenRouterCatalog::class)->models())->toThrow(ModelCatalogUnavailableException::class);
});

describe('endpoint', function () {
    beforeEach(fn () => Sanctum::actingAs(ais_super_admin()));

    it('returns the whole list and the families as an aggregate, no pagination', function () {
        $response = $this->getJson('/api/ai-assistant/models')->assertOk();

        expect(array_column($response->json('data.models'), 'id'))->toHaveCount(6)
            ->and($response->json('data.models.0.prices.input'))->toBe('8')
            ->and($response->json('data.models.1.outputs'))->toBe(['text', 'image'])
            ->and($response->json('data.models.0.inputs'))->toBe(['text', 'document', 'image'])
            ->and($response->json('data.families'))->toBe([
                ['name' => 'Acme', 'model_count' => 2, 'latest_release_at' => '2026-11-09T19:49:41+00:00'],
                ['name' => 'Anthropic', 'model_count' => 2, 'latest_release_at' => '2026-11-09T19:49:41+00:00'],
                ['name' => 'Amazon', 'model_count' => 2, 'latest_release_at' => '2025-10-09T08:53:20+00:00'],
            ])
            ->and($response->json())->not->toHaveKey('pagination');
        // The list, then the trend order and the ranking for the usage columns.
        Http::assertSentCount(3);
    });

    it('carries trend and tool usage per model, with the source date, and a null for models outside the ranking', function () {
        $data = $this->getJson('/api/ai-assistant/models')->assertOk()->json('data');
        $byId = array_column($data['models'], null, 'id');

        expect($byId['anthropic/claude-fable-5.2']['trend_rank'])->toBe(1)
            ->and($byId['anthropic/claude-fable-5.2']['tool_usage_7d'])->toBe(1500)
            ->and($byId['amazon/nova']['trend_rank'])->toBe(3)
            ->and($byId['amazon/nova']['tool_usage_7d'])->toBe(70)
            ->and($byId['amazon/ergo']['tool_usage_7d'])->toBeNull()
            ->and($data['as_of'])->toBe('2026-12-10T02:00:00.000Z')
            ->and($data['unavailable_reason'])->toBeNull();
    });

    it('leaves the usage empty with a fixed reason without a key, and the list still works', function () {
        AiServiceCredential::query()->delete();

        $data = $this->getJson('/api/ai-assistant/models')->assertOk()->json('data');

        expect($data['models'])->toHaveCount(6)
            ->and(array_filter(array_column($data['models'], 'tool_usage_7d')))->toBe([])
            ->and($data['unavailable_reason'])->toBe('no_key')
            ->and($data['as_of'])->toBeNull();
        Http::assertNotSent(fn (Request $r) => str_contains($r->url(), 'rankings-daily'));
    });

    it('leaves the usage empty when the ranking does not answer, and the list still works', function () {
        // Another host: an earlier fake of the same host would win.
        config()->set('ai-assistant.openrouter.base_url', 'https://ranking-down.test/api/v1');
        Http::fake([
            'ranking-down.test/api/v1/models*' => Http::response(orc_body()),
            'ranking-down.test/api/v1/datasets/rankings-daily*' => Http::response('down '.ORC_KEY, 500),
        ]);

        $response = $this->getJson('/api/ai-assistant/models')->assertOk();

        expect($response->json('data.models'))->toHaveCount(6)
            ->and($response->json('data.unavailable_reason'))->toBe('unavailable')
            ->and($response->json('data.models.0.tool_usage_7d'))->toBeNull()
            ->and($response->json('data.models.0.trend_rank'))->toBe(1)
            ->and($response->getContent())->not->toContain(ORC_KEY);
    });

    it('exposes inputs and reasoning of each model for the tickets that read capabilities', function () {
        $fable = $this->getJson('/api/ai-assistant/models')->assertOk()->json('data.models.0');

        expect($fable['inputs'])->toBe(['text', 'document', 'image'])
            ->and($fable['reasoning_levels'])->toBe(['max', 'high', 'low'])
            ->and($fable['reasoning_default'])->toBe('high')
            ->and($fable['reasoning_required'])->toBeTrue();
    });

    it('caches the list: the second call does not reach OpenRouter', function () {
        $this->getJson('/api/ai-assistant/models')->assertOk();
        $this->getJson('/api/ai-assistant/models')->assertOk();

        Http::assertSentCount(3);
    });

    it('answers 503 with the fixed text and no key when OpenRouter fails', function () {
        Cache::flush();
        orc_fake_failure();

        $response = $this->getJson('/api/ai-assistant/models')->assertStatus(503)
            ->assertJsonPath('message', 'The model list is not available. Try again later.');
        expect($response->getContent())->not->toContain(ORC_KEY);
    });

    it('is closed to users who are not super-admin', function () {
        Sanctum::actingAs(User::factory()->create());

        $this->getJson('/api/ai-assistant/models')->assertForbidden();
    });
});
