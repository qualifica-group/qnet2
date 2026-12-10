<?php

use App\Services\AiAssistant\Catalog\ModelDescriptor;
use App\Services\AiAssistant\Catalog\ModelFamily;
use App\Services\AiAssistant\Catalog\ModelInput;
use App\Services\AiAssistant\Catalog\ModelPrices;
use App\Services\AiAssistant\Catalog\OpenRouterModelMapper;

function correctionsDescriptor(string $family, ?string $releasedAt): ModelDescriptor
{
    return new ModelDescriptor($family.'/m', 'm', $family, $releasedAt, 1000, null, [ModelInput::Text], [], null, false, true, new ModelPrices('1', '2'));
}

function correctionsModel(array $overrides = []): array
{
    return $overrides + [
        'id' => 'acme/model',
        'name' => 'Acme: Model',
        'created' => 1794253781,
        'context_length' => 1000,
        'architecture' => ['input_modalities' => ['text'], 'output_modalities' => ['text']],
        'pricing' => ['prompt' => '0.000001', 'completion' => '0.000002'],
        'supported_parameters' => ['tools'],
    ];
}

it('compares release dates as instants, not as strings, when the offsets differ', function () {
    // 2026-01-01T23:00+05:00 is 18:00Z, earlier than 2026-01-01T20:00Z although the string is larger
    $families = ModelFamily::aggregate([
        correctionsDescriptor('Early', '2026-01-01T23:00:00+05:00'),
        correctionsDescriptor('Late', '2026-01-01T20:00:00Z'),
        correctionsDescriptor('Mixed', '2026-01-01T23:00:00+05:00'),
        correctionsDescriptor('Mixed', '2026-01-01T19:00:00Z'),
    ]);

    expect(array_map(fn (ModelFamily $f): string => $f->name, $families))->toBe(['Late', 'Mixed', 'Early'])
        ->and($families[1]->latestReleaseAt)->toBe('2026-01-01T19:00:00Z');
});

it('skips a malformed model row instead of failing', function (array $override) {
    $descriptors = (new OpenRouterModelMapper)->map([correctionsModel($override), correctionsModel(['id' => 'ok/model'])]);

    expect(array_map(fn (ModelDescriptor $m): string => $m->id, $descriptors))->toBe(['ok/model']);
})->with([
    'parameters as a string' => [['supported_parameters' => 'tools']],
    'parameters as an object' => [['supported_parameters' => new stdClass]],
]);

it('reads a malformed reasoning block as no levels', function () {
    $descriptors = (new OpenRouterModelMapper)->map([correctionsModel(['reasoning' => ['supported_efforts' => 'high']])]);

    expect($descriptors[0]->reasoningLevels)->toBe([]);
});

it('removes the family from the name once more when the name repeats it', function () {
    $descriptors = (new OpenRouterModelMapper)->map([correctionsModel(['id' => 'deepseek/v3', 'name' => 'DeepSeek: DeepSeek V3.1'])]);

    expect($descriptors[0]->family)->toBe('DeepSeek')->and($descriptors[0]->name)->toBe('V3.1');
});
