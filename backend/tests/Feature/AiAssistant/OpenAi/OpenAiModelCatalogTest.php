<?php

use App\Enums\AiService;
use App\Services\AiAssistant\Catalog\ApiKeySource;
use App\Services\AiAssistant\Catalog\ModelCatalogUnavailableException;
use App\Services\AiAssistant\Catalog\ModelInput;
use App\Services\AiAssistant\Catalog\ModelOutput;
use App\Services\AiAssistant\OpenAi\OpenAiModelCatalog;
use App\Services\AiAssistant\OpenAi\OpenAiModelMatcher;
use App\Services\AiAssistant\Prices\DirectModelPriceService;
use Illuminate\Http\Client\Factory;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

const OAC_KEY = 'sk-fake-catalog-key-7777';

function oac_catalog(?string $key = OAC_KEY): OpenAiModelCatalog
{
    $keys = new class($key) implements ApiKeySource
    {
        public function __construct(private ?string $key) {}

        public function keyFor(AiService $service): ?string
        {
            return $this->key;
        }
    };

    return new OpenAiModelCatalog($keys, 'https://openai.test/v1', app(DirectModelPriceService::class));
}

function oac_router(string $id, array $extra = []): array
{
    return $extra + [
        'id' => 'openai/'.$id,
        'canonical_slug' => 'openai/'.$id,
        'name' => 'OpenAI: '.strtoupper($id),
        'created' => 1794938432,
        'context_length' => 1050000,
        'architecture' => ['input_modalities' => ['file', 'image', 'text'], 'output_modalities' => ['text']],
        'pricing' => ['prompt' => '0.000008', 'completion' => '0.00004', 'input_cache_read' => '0.0000004', 'input_cache_write' => '0.00001'],
        'top_provider' => ['max_completion_tokens' => 128000],
        'supported_parameters' => ['tools', 'reasoning'],
        'reasoning' => ['mandatory' => true, 'supported_efforts' => ['max', 'xhigh', 'high', 'medium', 'low'], 'default_effort' => 'medium'],
    ];
}

function oac_fake(array $own, array $router): void
{
    Cache::flush();
    config()->set('ai-assistant.openrouter.base_url', 'https://openrouter.test/api/v1');
    Http::swap(new Factory);
    Http::fake([
        'openai.test/v1/models' => Http::response(['object' => 'list', 'data' => array_map(fn (string $id) => ['id' => $id, 'object' => 'model', 'created' => 1700000000, 'owned_by' => 'openai'], $own)]),
        'openrouter.test/api/v1/models*' => Http::response(['data' => $router]),
    ]);
}

it('lists the models of the key that call tools, with context, inputs, levels and prices from the public catalog', function () {
    oac_fake(['gpt-6.2-astra', 'text-embedding-3-large'], [oac_router('gpt-6.2-astra')]);

    $models = oac_catalog()->models();

    expect($models)->toHaveCount(1);
    $model = $models[0];
    expect($model->id)->toBe('gpt-6.2-astra')
        ->and($model->name)->toBe('GPT-6.2-ASTRA')
        ->and($model->family)->toBe('openai')
        ->and($model->contextLength)->toBe(1050000)
        ->and($model->maxOutputTokens)->toBe(128000)
        ->and($model->inputs)->toBe([ModelInput::Text, ModelInput::Image, ModelInput::Document])
        ->and($model->reasoningLevels)->toBe(['low', 'medium', 'high', 'xhigh', 'max'])
        ->and($model->reasoningDefault)->toBe('medium')
        ->and($model->reasoningRequired)->toBeTrue()
        ->and($model->supportsTools)->toBeTrue()
        ->and($model->prices->toArray())->toBe(['input' => '8', 'output' => '40', 'cache_read' => '0.4', 'cache_write' => '10', 'reasoning' => null])
        ->and($model->releasedAt)->toBe('2026-11-17T18:00:32+00:00');
});

it('asks the key for the models with the bearer token and never leaks it in the result', function () {
    oac_fake(['gpt-6.2-astra'], [oac_router('gpt-6.2-astra')]);

    $models = oac_catalog()->models();

    Http::assertSent(fn ($request) => $request->url() === 'https://openai.test/v1/models' && $request->header('Authorization') === ['Bearer '.OAC_KEY]);
    Http::assertSent(fn ($request) => str_starts_with($request->url(), 'https://openrouter.test/api/v1/models') && ! $request->hasHeader('Authorization'));
    expect(json_encode(array_map(fn ($m) => $m->toArray(), $models)))->not->toContain(OAC_KEY);
});

it('matches an OpenAI snapshot to the public catalog by the declared rule', function (string $openAiId, string $routerId, ?string $canonical) {
    $router = oac_router($routerId, $canonical === null ? [] : ['canonical_slug' => 'openai/'.$canonical]);
    oac_fake([$openAiId], [$router]);

    $models = oac_catalog()->models();

    expect($models)->toHaveCount(1)->and($models[0]->contextLength)->toBe(1050000)->and($models[0]->id)->toBe($openAiId);
})->with([
    'same id' => ['gpt-6.1-terra', 'gpt-6.1-terra', null],
    'dated snapshot of an alias' => ['gpt-6.1-terra-2026-10-01', 'gpt-6.1-terra', null],
    'compact date of the public canonical slug' => ['gpt-6.1-terra-2026-10-01', 'gpt-6.1-terra', 'gpt-6.1-terra-20261001'],
]);

it('never matches a batch variant of the public catalog', function () {
    $matcher = new OpenAiModelMatcher([oac_router('gpt-c:batch')]);

    expect($matcher->find('gpt-c'))->toBeNull()->and($matcher->find('gpt-c:batch'))->toBeNull();
});

it('keeps the matching rule in the matcher: exact id, canonical slug, then the id without its date', function () {
    $matcher = new OpenAiModelMatcher([
        oac_router('gpt-6-sol'),
        oac_router('gpt-6-sol-pro'),
        oac_router('gpt-5.4-mini', ['canonical_slug' => 'openai/gpt-5.4-mini-20260317']),
    ]);

    expect($matcher->find('gpt-6-sol')['id'])->toBe('openai/gpt-6-sol')
        ->and($matcher->find('gpt-6-sol-pro')['id'])->toBe('openai/gpt-6-sol-pro')
        ->and($matcher->find('gpt-6-sol-2026-11-01')['id'])->toBe('openai/gpt-6-sol')
        ->and($matcher->find('gpt-5.4-mini-2026-03-17')['id'])->toBe('openai/gpt-5.4-mini')
        ->and($matcher->find('gpt-6-sol-mini'))->toBeNull()
        ->and($matcher->find('gpt-6'))->toBeNull();
});

it('lists a chat model of the key that has no match with minimal data and no prices', function () {
    oac_fake(['gpt-7-new', 'whisper-1', 'dall-e-3', 'gpt-image-2', 'gpt-realtime', 'o3-mini'], []);

    $models = oac_catalog()->models();

    expect(array_map(fn ($m) => $m->id, $models))->toBe(['gpt-7-new', 'o3-mini']);
    $model = $models[0];
    expect($model->name)->toBe('gpt-7-new')
        ->and($model->contextLength)->toBe(0)
        ->and($model->inputs)->toBe([ModelInput::Text])
        ->and($model->reasoningLevels)->toBe([])
        ->and($model->supportsTools)->toBeTrue()
        ->and($model->prices->toArray())->toBe(['input' => null, 'output' => null, 'cache_read' => null, 'cache_write' => null, 'reasoning' => null]);
});

it('leaves out a matched model that does not call tools, or does not write text', function () {
    oac_fake(['gpt-a', 'gpt-b'], [
        oac_router('gpt-a', ['supported_parameters' => ['max_tokens']]),
        oac_router('gpt-b', ['architecture' => ['input_modalities' => ['text'], 'output_modalities' => ['image']]]),
    ]);

    expect(oac_catalog()->models())->toBe([]);
});

it('drops audio from the inputs and reads a model without reasoning as taking no level', function () {
    oac_fake(['gpt-d'], [oac_router('gpt-d', [
        'architecture' => ['input_modalities' => ['text', 'audio'], 'output_modalities' => ['text']],
        'reasoning' => null,
        'supported_parameters' => ['tools'],
    ])]);

    $model = oac_catalog()->models()[0];

    expect($model->inputs)->toBe([ModelInput::Text])
        ->and($model->reasoningLevels)->toBe([])
        ->and($model->reasoningDefault)->toBeNull()
        ->and($model->reasoningRequired)->toBeFalse();
});

it('still lists the models of the key when the public catalog is down, and does not cache that', function () {
    Cache::flush();
    config()->set('ai-assistant.openrouter.base_url', 'https://openrouter.test/api/v1');
    Http::swap(new Factory);
    Http::fake([
        'openai.test/v1/models' => Http::response(['data' => [['id' => 'gpt-6-sol']]]),
        'openrouter.test/*' => Http::response([], 503),
    ]);

    expect(oac_catalog()->models()[0]->contextLength)->toBe(0);

    oac_fake(['gpt-6-sol'], [oac_router('gpt-6-sol')]);
    Cache::flush();
    expect(oac_catalog()->models()[0]->contextLength)->toBe(1050000);
});

it('caches the list and finds one model by id', function () {
    oac_fake(['gpt-6-sol'], [oac_router('gpt-6-sol')]);
    config()->set('ai-assistant.settings.models_cache_seconds', 300);

    $catalog = oac_catalog();

    expect($catalog->find('gpt-6-sol')?->id)->toBe('gpt-6-sol')->and($catalog->find('nope'))->toBeNull();
    $catalog->models();
    // the key's list, the public catalog for context and levels, the public catalog again for the prices
    Http::assertSentCount(3);
});

it('is unavailable without a key, when the key is refused or when the service is down', function (?string $key, int $status) {
    oac_fake([], []);
    Http::swap(new Factory);
    Http::fake(['openai.test/*' => Http::response(['error' => ['code' => 'x']], $status)]);

    expect(fn () => oac_catalog($key)->models())->toThrow(ModelCatalogUnavailableException::class);
})->with([
    'no key' => [null, 200],
    'refused' => [OAC_KEY, 401],
    'down' => [OAC_KEY, 503],
]);

it('says it is the OpenAI catalog', function () {
    expect(oac_catalog()->service())->toBe(AiService::OpenAi);
});

it('takes the outputs of a model from its match on OpenRouter, text only when there is no match', function () {
    oac_fake(['gpt-a', 'gpt-new'], [oac_router('gpt-a', ['architecture' => ['input_modalities' => ['text'], 'output_modalities' => ['text', 'image']]])]);

    $outputs = collect(oac_catalog()->models())->mapWithKeys(fn ($m) => [$m->id => $m->outputs])->all();

    expect($outputs)->toBe(['gpt-a' => [ModelOutput::Text, ModelOutput::Image], 'gpt-new' => [ModelOutput::Text]]);
});
