<?php

use App\Models\AiAssistantSetting;
use App\Models\AiFallbackModel;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Factory;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Laravel\Sanctum\Sanctum;

uses(RefreshDatabase::class);

// Spec "Catena dei modelli": one ordered list, position 1 is the main model; level and provider belong to the position.

const CHAIN_MAIN = 'deepseek/deepseek-v4-flash-0731';

function chain_models_response(): array
{
    $model = fn (string $id, array $input, ?array $reasoning) => array_filter([
        'id' => $id, 'name' => $id, 'context_length' => 100000,
        'architecture' => ['input_modalities' => $input, 'output_modalities' => ['text']],
        'pricing' => ['prompt' => '0.000001', 'completion' => '0.000002'],
        'supported_parameters' => ['tools'],
        'reasoning' => $reasoning,
    ]);

    return ['data' => [
        $model(CHAIN_MAIN, ['text'], ['supported_efforts' => ['low', 'medium', 'high', 'none'], 'default_effort' => 'medium', 'mandatory' => false]),
        $model('acme/thinker', ['text'], ['supported_efforts' => ['low', 'high'], 'default_effort' => 'low', 'mandatory' => false]),
        $model('acme/plain', ['text'], null),
        $model('acme/vision', ['text', 'image'], null),
        $model('acme/plain-two', ['text'], null),
        $model('acme/plain-three', ['text'], null),
        $model('acme/plain-four', ['text'], null),
    ]];
}

beforeEach(function () {
    ais_fake_openrouter(fn (Request $request) => preg_match('#/models/.+/endpoints$#', $request->url()) === 1
        ? Http::response(['data' => ['endpoints' => array_map(fn (string $tag): array => [
            // REQUIREMENT CHANGED: require_parameters is on by default and the positions save levels, so the provider must declare the reasoning
            'tag' => $tag, 'provider_name' => ucfirst($tag), 'supported_parameters' => ['tools', 'reasoning'], 'quantization' => 'fp8',
            'pricing' => ['prompt' => '0.000001', 'completion' => '0.000002'],
        ], ['fast', 'slow'])]])
        : Http::response(chain_models_response()));
    Sanctum::actingAs(ais_super_admin());
    $this->putJson('/api/ai-assistant/settings/routing', ['zdr' => false, 'data_collection' => 'allow'])->assertOk();
});

function chain_save(array $positions)
{
    return test()->putJson('/api/ai-assistant/settings/chain', ['positions' => $positions]);
}

function chain_read(): array
{
    return test()->getJson('/api/ai-assistant/settings')->assertOk()->json('data.sections.chain.positions');
}

it('reads the main model alone at first, with no level and no provider (the fastest at the moment)', function () {
    expect(chain_read())->toBe([['model_id' => CHAIN_MAIN, 'reasoning_effort' => null, 'preferred_providers' => []]]);
});

it('saves the chain and reads it back by position, the main model on the row and the reserves in their table', function () {
    chain_save([
        ['model_id' => CHAIN_MAIN, 'reasoning_effort' => 'high', 'preferred_providers' => ['fast']],
        ['model_id' => 'acme/thinker', 'reasoning_effort' => 'low', 'preferred_providers' => []],
        ['model_id' => 'acme/plain', 'reasoning_effort' => null, 'preferred_providers' => ['fast']],
    ])->assertOk();

    expect(chain_read())->toBe([
        ['model_id' => CHAIN_MAIN, 'reasoning_effort' => 'high', 'preferred_providers' => ['fast']],
        ['model_id' => 'acme/thinker', 'reasoning_effort' => 'low', 'preferred_providers' => []],
        ['model_id' => 'acme/plain', 'reasoning_effort' => null, 'preferred_providers' => ['fast']],
    ]);
    expect(AiAssistantSetting::query()->first()->only(['model_id', 'reasoning_effort', 'preferred_providers']))
        ->toBe(['model_id' => CHAIN_MAIN, 'reasoning_effort' => 'high', 'preferred_providers' => ['fast']])
        ->and(AiFallbackModel::query()->orderBy('position')->pluck('model_id')->all())->toBe(['acme/thinker', 'acme/plain']);
});

it('promotes a reserve to main model with its own level and provider when the list is reordered', function () {
    chain_save([
        ['model_id' => CHAIN_MAIN, 'reasoning_effort' => 'high', 'preferred_providers' => ['fast']],
        ['model_id' => 'acme/thinker', 'reasoning_effort' => 'low', 'preferred_providers' => []],
    ])->assertOk();

    // Level and provider left out: each model keeps what it had
    chain_save([['model_id' => 'acme/thinker'], ['model_id' => CHAIN_MAIN]])->assertOk();

    expect(chain_read())->toBe([
        ['model_id' => 'acme/thinker', 'reasoning_effort' => 'low', 'preferred_providers' => []],
        ['model_id' => CHAIN_MAIN, 'reasoning_effort' => 'high', 'preferred_providers' => ['fast']],
    ]);
    expect(AiAssistantSetting::query()->first()->model_id)->toBe('acme/thinker');
});

it('keeps the providers of a model swapped into the main place when they equal those of the model it replaces', function () {
    chain_save([
        ['model_id' => CHAIN_MAIN, 'reasoning_effort' => null, 'preferred_providers' => ['fast']],
        ['model_id' => 'acme/plain', 'reasoning_effort' => null, 'preferred_providers' => ['fast', 'slow']],
    ])->assertOk();

    chain_save([
        ['model_id' => 'acme/plain', 'reasoning_effort' => null, 'preferred_providers' => ['fast']],
        ['model_id' => CHAIN_MAIN, 'reasoning_effort' => null, 'preferred_providers' => ['fast']],
    ])->assertOk();

    expect(chain_read()[0])->toBe(['model_id' => 'acme/plain', 'reasoning_effort' => null, 'preferred_providers' => ['fast']]);
});

it('gives the defaults to a model that is new to the chain and refuses the old level sent with it', function () {
    chain_save([
        ['model_id' => CHAIN_MAIN],
        ['model_id' => 'acme/thinker', 'reasoning_effort' => 'high'],
    ])->assertOk();

    chain_save([['model_id' => CHAIN_MAIN], ['model_id' => 'acme/plain']])->assertOk();
    expect(chain_read()[1])->toBe(['model_id' => 'acme/plain', 'reasoning_effort' => null, 'preferred_providers' => []]);

    chain_save([['model_id' => CHAIN_MAIN], ['model_id' => 'acme/plain-two', 'reasoning_effort' => 'high']])
        ->assertUnprocessable()->assertJsonValidationErrors(['positions.1.reasoning_effort']);
});

it('refuses by position and saves nothing: duplicates, unknown model, level, provider, inputs', function () {
    chain_save([['model_id' => CHAIN_MAIN, 'reasoning_effort' => 'high'], ['model_id' => 'acme/plain']])->assertOk();

    $errors = chain_save([
        ['model_id' => 'acme/plain'],
        ['model_id' => 'acme/plain'],
        ['model_id' => 'acme/thinker', 'reasoning_effort' => 'none'],
        ['model_id' => 'acme/plain-two', 'preferred_providers' => ['nobody']],
        ['model_id' => 'nobody/nothing'],
    ])->assertUnprocessable()->json('errors');
    expect($errors)->toHaveKey('positions.4.model_id');

    $errors = chain_save([
        ['model_id' => 'acme/plain'],
        ['model_id' => 'acme/plain'],
        ['model_id' => 'acme/thinker', 'reasoning_effort' => 'none'],
        ['model_id' => 'acme/plain-two', 'preferred_providers' => ['nobody']],
    ])->assertUnprocessable()->json('errors');
    expect($errors['positions.1.model_id'][0])->toBe(__('ai_fallback.same_as_main'));

    $errors = chain_save([
        ['model_id' => CHAIN_MAIN],
        ['model_id' => 'acme/thinker', 'reasoning_effort' => 'none'],
        ['model_id' => 'acme/plain-two', 'preferred_providers' => ['nobody']],
    ])->assertUnprocessable()->json('errors');
    expect($errors['positions.1.reasoning_effort'][0])->toBe(__('ai_fallback.level_not_allowed', ['level' => 'none']))
        ->and($errors['positions.2.preferred_providers.0'][0])->toBe(__('ai_fallback.provider_not_available'));

    chain_save([['model_id' => 'acme/vision'], ['model_id' => 'acme/plain']])
        ->assertUnprocessable()->assertJsonValidationErrors(['positions.1.model_id']);

    expect(chain_read())->toBe([
        ['model_id' => CHAIN_MAIN, 'reasoning_effort' => 'high', 'preferred_providers' => []],
        ['model_id' => 'acme/plain', 'reasoning_effort' => null, 'preferred_providers' => []],
    ]);
});

it('refuses a duplicate between reserves', function () {
    $errors = chain_save([['model_id' => CHAIN_MAIN], ['model_id' => 'acme/plain'], ['model_id' => 'acme/plain']])
        ->assertUnprocessable()->json('errors');

    expect($errors['positions.2.model_id'][0])->toBe(__('ai_fallback.duplicate'));
});

it('takes from one to five positions', function () {
    chain_save([])->assertUnprocessable()->assertJsonValidationErrors(['positions']);

    chain_save([
        ['model_id' => CHAIN_MAIN], ['model_id' => 'acme/thinker'], ['model_id' => 'acme/plain'],
        ['model_id' => 'acme/plain-two'], ['model_id' => 'acme/plain-three'], ['model_id' => 'acme/plain-four'],
    ])->assertUnprocessable()->assertJsonValidationErrors(['positions']);

    chain_save([['model_id' => CHAIN_MAIN]])->assertOk();
    chain_save([
        ['model_id' => CHAIN_MAIN], ['model_id' => 'acme/thinker'], ['model_id' => 'acme/plain'],
        ['model_id' => 'acme/plain-two'], ['model_id' => 'acme/plain-three'],
    ])->assertOk();
    expect(chain_read())->toHaveCount(5);
});

it('answers 403 to anyone but the super-admin', function () {
    Sanctum::actingAs(User::factory()->create());

    chain_save([['model_id' => CHAIN_MAIN]])->assertForbidden();
});

it('takes the level none only from a model that declares it, and no level from a model without levels', function () {
    chain_save([['model_id' => CHAIN_MAIN, 'reasoning_effort' => 'none']])->assertOk();

    $errors = chain_save([
        ['model_id' => CHAIN_MAIN],
        ['model_id' => 'acme/thinker', 'reasoning_effort' => 'none'],
        ['model_id' => 'acme/plain', 'reasoning_effort' => 'low'],
    ])->assertUnprocessable()->json('errors');

    expect(array_keys($errors))->toBe(['positions.1.reasoning_effort', 'positions.2.reasoning_effort']);
});

it('refuses a provider tag with spaces or markup, naming the provider', function (mixed $bad) {
    chain_save([['model_id' => CHAIN_MAIN, 'preferred_providers' => ['fast', $bad]]])
        ->assertUnprocessable()->assertJsonValidationErrors(['positions.0.preferred_providers.1']);

    expect(AiAssistantSetting::query()->first()->preferred_providers)->toBeEmpty();
})->with(['a b', '<script>', str_repeat('a', 121)]);

it('saves several providers in the order given, the same on a reserve, and reads them back', function () {
    chain_save([
        ['model_id' => CHAIN_MAIN, 'preferred_providers' => ['slow', 'fast']],
        ['model_id' => 'acme/plain', 'preferred_providers' => ['fast', 'slow']],
    ])->assertOk();

    expect(chain_read())->toBe([
        ['model_id' => CHAIN_MAIN, 'reasoning_effort' => null, 'preferred_providers' => ['slow', 'fast']],
        ['model_id' => 'acme/plain', 'reasoning_effort' => null, 'preferred_providers' => ['fast', 'slow']],
    ]);
});

it('refuses a provider listed twice and a list longer than the configured maximum, by provider', function () {
    chain_save([['model_id' => CHAIN_MAIN, 'preferred_providers' => ['fast', 'fast']]])
        ->assertUnprocessable()->assertJsonValidationErrors(['positions.0.preferred_providers.0', 'positions.0.preferred_providers.1']);

    config(['ai-assistant.settings.preferred_providers_max' => 2]);
    chain_save([['model_id' => CHAIN_MAIN, 'preferred_providers' => ['fast', 'slow', 'third']]])
        ->assertUnprocessable()->assertJsonValidationErrors(['positions.0.preferred_providers']);
    chain_save([['model_id' => CHAIN_MAIN, 'preferred_providers' => ['fast', 'slow']]])->assertOk();
});

it('accepts only new providers that serve the model, naming the one refused, and keeps the saved ones without asking OpenRouter again', function () {
    chain_save([['model_id' => CHAIN_MAIN, 'preferred_providers' => ['fast']]])->assertOk();

    // A saved provider can stay and move; the new one is checked, and the one refused is named
    $errors = chain_save([['model_id' => CHAIN_MAIN, 'preferred_providers' => ['nobody', 'fast']]])->assertUnprocessable()->json('errors');
    expect(array_keys($errors))->toBe(['positions.0.preferred_providers.0']);

    Http::fake(['*' => Http::response('down', 500)]);
    chain_save([['model_id' => CHAIN_MAIN]])->assertOk();
    expect(chain_read()[0]['preferred_providers'])->toBe(['fast']);
});

it('clears the providers with an empty list, back to the fastest at the moment', function () {
    chain_save([['model_id' => CHAIN_MAIN, 'preferred_providers' => ['fast']]])->assertOk();

    chain_save([['model_id' => CHAIN_MAIN, 'preferred_providers' => []]])->assertOk();
    expect(chain_read()[0]['preferred_providers'])->toBe([]);
});

it('keeps a provider already saved on the model when the level changes, even if it no longer qualifies', function () {
    chain_save([['model_id' => CHAIN_MAIN, 'reasoning_effort' => 'high', 'preferred_providers' => ['fast']]])->assertOk();
    Http::swap(new Factory);
    ais_fake_openrouter(fn (Request $request) => preg_match('#/models/.+/endpoints$#', $request->url()) === 1
        ? Http::response(['data' => ['endpoints' => [[
            'tag' => 'slow', 'provider_name' => 'Slow', 'supported_parameters' => ['tools', 'reasoning'], 'quantization' => 'fp8',
            'pricing' => ['prompt' => '0.000001', 'completion' => '0.000002'],
        ]]]])
        : Http::response(chain_models_response()));

    chain_save([['model_id' => CHAIN_MAIN, 'reasoning_effort' => 'low', 'preferred_providers' => ['fast']]])->assertOk();

    expect(chain_read())->toBe([['model_id' => CHAIN_MAIN, 'reasoning_effort' => 'low', 'preferred_providers' => ['fast']]]);
});
