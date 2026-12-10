<?php

use App\Services\AiAssistant\Catalog\ModelCatalogUnavailableException;
use App\Services\AiAssistant\Catalog\ModelInput;
use App\Services\AiAssistant\Prices\OpenRouterPublicPrices;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

require_once __DIR__.'/AnthropicTestHelpers.php';

beforeEach(function () {
    Cache::flush();
    // An empty public price list: the catalog asks no one for prices and lists the models without them
    Cache::put(OpenRouterPublicPrices::CACHE_KEY, [], 300);
    config(['ai-assistant.settings.models_cache_seconds' => 300]);
});

it('lists the active models of the key with line, date, context, output, levels and inputs', function () {
    $off = ['supported' => false];
    Http::fake(['anthropic.test/v1/models*' => Http::response([
        'data' => [
            anthropic_model('claude-opus-5-5', 'Claude Opus 5.5', 'opus', anthropic_caps()),
            anthropic_model('claude-haiku-4-5', 'Claude Haiku 4.5', 'haiku', anthropic_caps([
                'pdf_input' => $off, 'image_input' => $off,
                'effort' => ['supported' => false, 'low' => $off, 'medium' => $off, 'high' => $off, 'max' => $off, 'xhigh' => null],
                'thinking' => ['types' => ['adaptive' => $off, 'enabled' => ['supported' => true], 'disabled' => ['supported' => true]]],
            ]), ['max_input_tokens' => 200000, 'max_tokens' => 64000, 'created_at' => '1970-01-01T00:00:00Z']),
        ],
        'has_more' => false, 'first_id' => 'a', 'last_id' => 'b',
    ])]);

    $models = anthropic_catalog()->models();

    expect($models)->toHaveCount(2);
    [$opus, $haiku] = $models;
    expect($opus->id)->toBe('claude-opus-5-5')
        ->and($opus->name)->toBe('5.5')
        ->and($opus->family)->toBe('Opus')
        ->and($opus->releasedAt)->toBe('2026-09-21T00:00:00Z')
        ->and($opus->contextLength)->toBe(1000000)
        ->and($opus->maxOutputTokens)->toBe(128000)
        ->and($opus->inputs)->toBe([ModelInput::Text, ModelInput::Document, ModelInput::Image])
        ->and($opus->reasoningLevels)->toBe(['low', 'medium', 'high', 'xhigh', 'max'])
        ->and($opus->reasoningRequired)->toBeTrue()
        ->and($opus->supportsTools)->toBeTrue()
        ->and($opus->prices->input)->toBeNull();
    expect($haiku->inputs)->toBe([ModelInput::Text])
        ->and($haiku->reasoningLevels)->toBe([])
        ->and($haiku->reasoningRequired)->toBeFalse()
        ->and($haiku->releasedAt)->toBeNull();

    Http::assertSent(fn (Request $r) => $r->hasHeader('x-api-key', ANTHROPIC_TEST_KEY)
        && $r->hasHeader('anthropic-version')
        && str_contains($r->url(), 'limit=1000')
        && str_contains(urldecode($r->url()), 'lifecycle[]=active'));
});

it('follows the pages, caches the list and finds a model by id', function () {
    Http::fake([
        'anthropic.test/v1/models*after_id=m1*' => Http::response(['data' => [anthropic_model('m2', 'Claude Sonnet 5.5', 'sonnet', anthropic_caps())], 'has_more' => false, 'last_id' => 'm2']),
        'anthropic.test/v1/models*' => Http::response(['data' => [anthropic_model('m1', 'Claude Opus 5.5', 'opus', anthropic_caps())], 'has_more' => true, 'last_id' => 'm1']),
    ]);

    $catalog = anthropic_catalog();

    expect($catalog->models())->toHaveCount(2)
        ->and($catalog->find('m2')?->family)->toBe('Sonnet')
        ->and($catalog->find('nope'))->toBeNull();
    Http::assertSentCount(2);
});

it('does not show the models of a replaced key from the cache', function () {
    Http::fake(['anthropic.test/*' => Http::response(['data' => [anthropic_model('m1', 'Claude Opus 5.5', 'opus', anthropic_caps())], 'has_more' => false])]);

    anthropic_catalog('sk-ant-FAKE-ONE')->models();
    anthropic_catalog('sk-ant-FAKE-TWO')->models();

    Http::assertSentCount(2);
});

it('is unavailable without a key, on a refused key and on a failing service, with no secret in the message', function (?string $key, int $status) {
    Http::fake(['anthropic.test/*' => Http::response(['type' => 'error', 'error' => ['type' => 'authentication_error', 'message' => 'bad '.ANTHROPIC_TEST_KEY]], $status)]);

    try {
        anthropic_catalog($key)->models();
        $this->fail('expected an exception');
    } catch (ModelCatalogUnavailableException $e) {
        expect($e->getMessage())->not->toContain(ANTHROPIC_TEST_KEY);
    }
})->with([[null, 200], [ANTHROPIC_TEST_KEY, 401], [ANTHROPIC_TEST_KEY, 529]]);

it('says which models adapt thinking and which levels the model accepts', function () {
    Http::fake(['anthropic.test/*' => Http::response(['data' => [
        anthropic_model('old', 'Claude Opus 4.7', 'opus', anthropic_caps(['effort' => ['xhigh' => null, 'max' => ['supported' => false]]])),
    ], 'has_more' => false])]);

    $catalog = anthropic_catalog();

    expect($catalog->find('old')->reasoningLevels)->toBe(['low', 'medium', 'high'])
        ->and($catalog->adaptiveThinking('old'))->toBeTrue()
        ->and($catalog->adaptiveThinking('unknown'))->toBeFalse();
});

it('is unavailable when the answer has no list of models, instead of caching an empty one (giro 2, F1-6)', function () {
    Http::fake(['anthropic.test/*' => Http::response(['type' => 'error'], 200)]);

    expect(fn () => anthropic_catalog()->models())->toThrow(ModelCatalogUnavailableException::class);
});
