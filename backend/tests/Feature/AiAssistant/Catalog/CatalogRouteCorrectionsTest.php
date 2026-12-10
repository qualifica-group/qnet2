<?php

use App\Enums\AiService;
use App\Models\AiServiceCredential;
use App\Services\AiAssistant\Catalog\ModelCatalogUnavailableException;
use App\Services\AiAssistant\Prices\DirectModelPriceService;
use App\Services\AiAssistant\Settings\OpenRouterCatalog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Laravel\Sanctum\Sanctum;

uses(RefreshDatabase::class);

beforeEach(function () {
    Cache::flush();
    config()->set('ai-assistant.openrouter.base_url', 'https://openrouter.test/api/v1');
});

it('rejects a model id made of dot segments before any request leaves', function (string $model) {
    Http::fake();
    Sanctum::actingAs(ais_super_admin());

    $this->getJson('/api/ai-assistant/catalog/providers?service=openrouter&model='.urlencode($model))->assertUnprocessable();

    Http::assertNothingSent();
})->with(['acme/..', '../x', 'acme/.', './x']);

it('does not serve the providers of a key that was replaced', function () {
    Http::fake([
        '*/models/acme/text-pro/endpoints' => Http::response(['data' => ['endpoints' => []]]),
        '*/endpoints/zdr' => Http::response(['data' => []]),
    ]);
    Sanctum::actingAs(ais_super_admin());
    $url = '/api/ai-assistant/catalog/providers?service=openrouter&model=acme/text-pro';
    AiServiceCredential::query()->updateOrCreate(['service' => 'openrouter'], ['api_key' => 'sk-or-fake-first-key']);

    $this->getJson($url)->assertOk();
    $this->getJson($url)->assertOk();
    Http::assertSentCount(2);

    AiServiceCredential::query()->updateOrCreate(['service' => 'openrouter'], ['api_key' => 'sk-or-fake-second-key']);
    $this->getJson($url)->assertOk();

    Http::assertSentCount(4);
});

it('treats an OpenRouter answer without a model list as no answer', function (mixed $body) {
    Http::fake(['*/models*' => Http::response($body)]);

    expect(fn () => app(OpenRouterCatalog::class)->models())->toThrow(ModelCatalogUnavailableException::class);
    expect(app(OpenRouterCatalog::class)->supportsReasoning('acme/x'))->toBeFalse();
})->with([
    'a string' => [['data' => 'invalid']],
    'no data' => ['{}'],
]);

it('prefills the price of a dated snapshot from the canonical slug of the public catalog', function () {
    Http::fake(['*/models' => Http::response(['data' => [
        ['id' => 'openai/gpt-4o', 'canonical_slug' => 'openai/gpt-4o-2024-05-13', 'pricing' => ['prompt' => '0.0000025', 'completion' => '0.00001']],
    ]])]);

    $prices = app(DirectModelPriceService::class)->prefill(AiService::OpenAi, 'gpt-4o-2024-05-13');

    expect($prices?->toArray())->toMatchArray(['input' => '2.5', 'output' => '10']);
});

describe('suggested prices request', function () {
    beforeEach(function () {
        Http::fake(['*/models' => Http::response(['data' => []])]);
        Sanctum::actingAs(ais_super_admin());
    });

    it('accepts OpenAI, ids with a slash and 120 characters', function (string $service, string $modelId) {
        $this->getJson('/api/ai-assistant/suggested-prices?'.http_build_query(['service' => $service, 'model_id' => $modelId]))->assertOk();
    })->with([
        'openai' => ['openai', 'gpt-5'],
        'slash' => ['anthropic', 'vendor/model'],
        'limit' => ['openai', str_repeat('a', 120)],
    ]);

    it('rejects 121 characters, an array and an empty id', function (array $query) {
        $this->getJson('/api/ai-assistant/suggested-prices?'.http_build_query($query))->assertUnprocessable();
    })->with([
        'too long' => [['service' => 'openai', 'model_id' => str_repeat('a', 121)]],
        'array' => [['service' => 'openai', 'model_id' => ['gpt-5']]],
        'empty' => [['service' => 'openai', 'model_id' => '']],
    ]);
});
