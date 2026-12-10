<?php

use App\Models\AiFallbackModel;
use App\Services\AiAssistant\Settings\AiAssistantSettingsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;

uses(RefreshDatabase::class);

// REQUIREMENT CHANGED (spec 0456, ticket 18, decision 8): the request carries `reasoning.effort`, the level of the
// main model (saved, else the default of the model), instead of a token limit; the reserves are sent without it.

beforeEach(function () {
    aiapi_configure();
});

/** The model list the descriptors come from: the main model takes three levels, the reserve takes none. */
function reasoning_fake(?array $reasoning = ['supported_efforts' => ['low', 'medium', 'high'], 'default_effort' => 'medium', 'mandatory' => false], int $status = 200, array $reserve = ['supported_efforts' => ['low', 'high'], 'default_effort' => 'low', 'mandatory' => false]): void
{
    $model = fn (string $id, ?array $reasoning) => array_filter([
        'id' => $id, 'name' => $id, 'context_length' => 200000,
        'architecture' => ['input_modalities' => ['text'], 'output_modalities' => ['text']],
        'pricing' => ['prompt' => '0.000001', 'completion' => '0.000002'],
        'supported_parameters' => ['tools'],
        'reasoning' => $reasoning,
    ]);

    // Goes in before the helper's stubs, with a pattern that differs from the helper's, so the first answer is ours.
    Http::fake(['*/api/v1/models?*' => Http::response(['data' => [
        $model('deepseek/deepseek-v4-flash-0731', $reasoning),
        $model('vendor/chosen-model', $reserve),
    ]], $status)]);
}

function reasoning_run(array $bodies): array
{
    aiapi_fake_agent($bodies);
    $user = aiapi_user();
    aiapi_send($user, aiapi_conversation($user))->assertStatus(202);

    return aiapi_sent('chat/completions');
}

it('sends the default level of the model when none is saved, and no token limit', function () {
    reasoning_fake();

    $payload = reasoning_run([aiapi_text_body()])[0];

    expect($payload['reasoning'])->toBe(['effort' => 'medium']);
});

it('sends the level the administrator saved', function () {
    reasoning_fake();
    app(AiAssistantSettingsService::class)->current()->update(['reasoning_effort' => 'high']);

    expect(reasoning_run([aiapi_text_body()])[0]['reasoning'])->toBe(['effort' => 'high']);
});

it('sends no reasoning for a model that takes no level', function () {
    reasoning_fake(null);

    expect(reasoning_run([aiapi_text_body()])[0])->not->toHaveKey('reasoning');
});

it('sends no reasoning when the catalog cannot say, and the call still goes out', function () {
    reasoning_fake(status: 500);

    expect(reasoning_run([aiapi_text_body()])[0])->not->toHaveKey('reasoning');
});

it('sends the reserves no level: they use their own default', function () {
    reasoning_fake();
    app(AiAssistantSettingsService::class)->current()->update(['reasoning_effort' => 'high']);
    AiFallbackModel::query()->create(['position' => 1, 'model_id' => 'vendor/chosen-model']);
    Http::fake(['*/chat/completions' => function ($request) {
        return $request->data()['model'] === 'vendor/chosen-model'
            ? Http::response(aiapi_text_body(), 200, ['Content-Type' => 'text/event-stream'])
            : Http::response('', 503);
    }]);

    $sent = reasoning_run(array_fill(0, 5, ''));

    expect($sent[0]['reasoning'])->toBe(['effort' => 'high'])
        ->and($sent[1]['model'])->toBe('vendor/chosen-model')
        ->and($sent[1])->not->toHaveKey('reasoning');
});

it('sends a reserve that cannot go without reasoning its own default level', function () {
    reasoning_fake(reserve: ['supported_efforts' => ['low', 'high'], 'default_effort' => 'low', 'mandatory' => true]);
    AiFallbackModel::query()->create(['position' => 1, 'model_id' => 'vendor/chosen-model']);
    Http::fake(['*/chat/completions' => function ($request) {
        return $request->data()['model'] === 'vendor/chosen-model'
            ? Http::response(aiapi_text_body(), 200, ['Content-Type' => 'text/event-stream'])
            : Http::response('', 503);
    }]);

    $sent = reasoning_run(array_fill(0, 5, ''));

    expect($sent[1]['model'])->toBe('vendor/chosen-model')
        ->and($sent[1]['reasoning'])->toBe(['effort' => 'low']);
});
