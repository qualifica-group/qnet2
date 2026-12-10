<?php

use App\Models\AiFallbackModel;
use App\Models\AiOperatingParameterSetting;
use App\Services\AiAssistant\Settings\AiAssistantSettingsService;
use App\Services\AiAssistant\Settings\AiOperatingParameterCatalog;
use App\Services\AiAssistant\Settings\AiOperatingParametersService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;

uses(RefreshDatabase::class);

function operatingErrors(array $values): array
{
    try {
        app(AiOperatingParametersService::class)->save($values);
    } catch (ValidationException $e) {
        return $e->errors();
    }

    return [];
}

it('reads the defaults of today when nothing is saved', function () {
    $parameters = app(AiOperatingParametersService::class)->current();

    expect($parameters->get('agent.max_model_calls'))->toBe(8)
        ->and($parameters->overrides())->toBe([]);
});

it('saves a value, reads it back and leaves the other parameters at their default', function () {
    $service = app(AiOperatingParametersService::class);

    $saved = $service->save(['agent.max_model_calls' => 5]);

    expect($saved->get('agent.max_model_calls'))->toBe(5)
        ->and($service->current()->get('agent.max_tool_calls'))->toBe(12)
        ->and(AiOperatingParameterSetting::query()->count())->toBe(1)
        ->and(AiOperatingParameterSetting::query()->first()->values)->toBe(['agent.max_model_calls' => 5]);
});

it('keeps the values already saved when another one is saved, and null restores the default', function () {
    $service = app(AiOperatingParametersService::class);
    $service->save(['agent.max_model_calls' => 5, 'max_files' => 2]);

    $service->save(['max_files' => null, 'agent.max_tool_calls' => 20]);

    expect($service->current()->overrides())->toBe(['agent.max_model_calls' => 5, 'agent.max_tool_calls' => 20]);
});

it('feeds the snapshot of the turn', function () {
    app(AiOperatingParametersService::class)->save(['agent.max_model_calls' => 5]);

    expect(app(AiAssistantSettingsService::class)->forTurn()->operatingParameters->get('agent.max_model_calls'))->toBe(5);
});

it('refuses an unknown name, a wrong type and a value out of range, naming the field and saving nothing', function (string $name, mixed $value) {
    $errors = operatingErrors(['max_files' => 3, $name => $value]);

    expect($errors)->toHaveKey($name)
        ->and(AiOperatingParameterSetting::query()->count())->toBe(0);
})->with([
    'unknown name' => ['agent.nope', 1],
    'below minimum' => ['agent.max_model_calls', 0],
    'above maximum' => ['agent.max_model_calls', 51],
    'text' => ['agent.max_model_calls', '5'],
    'float for an integer' => ['agent.max_model_calls', 5.5],
]);

it('refuses a turn too long for the queue and names the cross-check text', function () {
    config(['queue.default' => 'database', 'queue.connections.database.retry_after' => 1900, 'ai-assistant.queue.process_timeout_seconds' => 900]);

    expect(operatingErrors(['agent.max_turn_seconds' => 700]))
        ->toBe(['agent.max_turn_seconds' => ['The turn duration plus the model and connector timeouts must stay under the queue process timeout.']]);
});

it('counts the fallback models of the chain when checking the turn duration', function () {
    config(['queue.default' => 'database', 'queue.connections.database.retry_after' => 1900, 'ai-assistant.queue.process_timeout_seconds' => 900]);
    foreach (['a/one', 'b/two', 'c/three', 'd/four'] as $position => $id) {
        AiFallbackModel::query()->create(['position' => $position + 1, 'model_id' => $id]);
    }

    expect(operatingErrors(['agent.max_turn_seconds' => 500]))->toHaveKey('agent.max_turn_seconds');
});

it('checks the combination of saved and new values: lowering the model timeout makes room for a longer turn', function () {
    config(['queue.default' => 'database', 'queue.connections.database.retry_after' => 1900, 'ai-assistant.queue.process_timeout_seconds' => 900]);

    expect(operatingErrors(['timeout_seconds' => 10, 'agent.max_turn_seconds' => 700]))->toBe([]);
});

it('describes every parameter with its definition and the value in force, for the form', function () {
    app(AiOperatingParametersService::class)->save(['agent.max_model_calls' => 5]);

    $form = app(AiOperatingParametersService::class)->describe();

    expect($form)->toHaveCount(count(AiOperatingParameterCatalog::definitions()));
    $first = collect($form)->firstWhere('name', 'agent.max_model_calls');
    expect($first)->toBe([
        'name' => 'agent.max_model_calls', 'type' => 'int', 'default' => 8, 'min' => 1, 'max' => 50,
        'unit' => 'calls', 'group' => 'turn', 'value' => 5,
    ]);
});
