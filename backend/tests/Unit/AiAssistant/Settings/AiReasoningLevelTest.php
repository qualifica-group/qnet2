<?php

use App\Services\AiAssistant\Catalog\ModelDescriptor;
use App\Services\AiAssistant\Catalog\ModelInput;
use App\Services\AiAssistant\Catalog\ModelPrices;
use App\Services\AiAssistant\Settings\AiReasoningLevel;

/** @param list<string> $levels */
function reasoningModel(array $levels, ?string $default, bool $required = false): ModelDescriptor
{
    return new ModelDescriptor('acme/m', 'm', 'Acme', null, 128000, null, [ModelInput::Text], $levels, $default, $required, true, new ModelPrices('1', '2'));
}

it('offers the levels the model declares, "none" only when declared and reasoning is not mandatory', function () {
    expect(AiReasoningLevel::allowed(reasoningModel(['high', 'medium', 'low'], 'medium')))->toBe(['high', 'medium', 'low'])
        ->and(AiReasoningLevel::allowed(reasoningModel(['high', 'medium', 'none'], 'medium')))->toBe(['high', 'medium', 'none'])
        ->and(AiReasoningLevel::allowed(reasoningModel(['high', 'none'], 'high', required: true)))->toBe(['high'])
        ->and(AiReasoningLevel::allowed(reasoningModel([], null)))->toBe([]);
});

it('preselects the default of the model, else nothing: the service decides', function () {
    expect(AiReasoningLevel::defaultFor(reasoningModel(['high', 'low'], 'low')))->toBe('low')
        ->and(AiReasoningLevel::defaultFor(reasoningModel(['high', 'low'], null)))->toBeNull()
        ->and(AiReasoningLevel::defaultFor(reasoningModel(['high', 'low'], 'none', required: true)))->toBeNull()
        ->and(AiReasoningLevel::defaultFor(reasoningModel(['high', 'low'], null, required: true)))->toBeNull()
        ->and(AiReasoningLevel::defaultFor(reasoningModel(['high', 'low'], 'minimal')))->toBeNull()
        ->and(AiReasoningLevel::defaultFor(reasoningModel([], 'low')))->toBeNull();
});

it('keeps a saved level the new model allows and drops one it does not', function () {
    $model = reasoningModel(['high', 'medium', 'none'], 'medium');

    expect(AiReasoningLevel::sanitize($model, 'high'))->toBe('high')
        ->and(AiReasoningLevel::sanitize($model, 'none'))->toBe('none')
        ->and(AiReasoningLevel::sanitize(reasoningModel(['high', 'medium'], 'medium'), 'none'))->toBeNull()
        ->and(AiReasoningLevel::sanitize($model, 'xhigh'))->toBeNull()
        ->and(AiReasoningLevel::sanitize(reasoningModel(['high'], 'high', required: true), 'none'))->toBeNull()
        ->and(AiReasoningLevel::sanitize(reasoningModel([], null), 'high'))->toBeNull()
        ->and(AiReasoningLevel::sanitize($model, null))->toBeNull();
});

it('resolves the level of a call: saved if allowed, else the default of the model', function () {
    $model = reasoningModel(['high', 'medium'], 'medium');

    expect(AiReasoningLevel::resolve($model, 'high'))->toBe('high')
        ->and(AiReasoningLevel::resolve($model, null))->toBe('medium')
        ->and(AiReasoningLevel::resolve($model, 'low'))->toBe('medium')
        ->and(AiReasoningLevel::resolve(reasoningModel([], null), 'high'))->toBeNull();
});

it('builds the OpenRouter reasoning object for the main model only', function () {
    $model = reasoningModel(['high', 'medium', 'none'], 'medium');

    expect(AiReasoningLevel::requestOption($model, 'high', main: true))->toBe(['effort' => 'high'])
        ->and(AiReasoningLevel::requestOption($model, 'none', main: true))->toBe(['effort' => 'none'])
        ->and(AiReasoningLevel::requestOption($model, null, main: true))->toBe(['effort' => 'medium'])
        ->and(AiReasoningLevel::requestOption($model, 'high', main: false))->toBeNull()
        ->and(AiReasoningLevel::requestOption(reasoningModel([], null), 'high', main: true))->toBeNull()
        ->and(AiReasoningLevel::requestOption(reasoningModel(['high'], null), null, main: true))->toBeNull()
        ->and(AiReasoningLevel::requestOption(reasoningModel(['high', 'medium'], 'medium'), 'none', main: true))->toBe(['effort' => 'medium']);
});
