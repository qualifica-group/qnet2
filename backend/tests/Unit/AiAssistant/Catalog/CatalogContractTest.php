<?php

use App\Services\AiAssistant\Catalog\ModelDescriptor;
use App\Services\AiAssistant\Catalog\ModelFamily;
use App\Services\AiAssistant\Catalog\ModelInput;
use App\Services\AiAssistant\Catalog\ModelOutput;
use App\Services\AiAssistant\Catalog\ModelPrices;

function descriptorFixture(string $id, string $family, ?string $releasedAt): ModelDescriptor
{
    return new ModelDescriptor($id, $id, $family, $releasedAt, 128000, null, [ModelInput::Text, ModelInput::Image], ['low', 'high'], 'low', false, true, new ModelPrices('1', '2'));
}

it('aggregates families with count and newest date, newest family first', function () {
    $families = ModelFamily::aggregate([
        descriptorFixture('a/1', 'Anthropic', '2026-01-10T00:00:00Z'),
        descriptorFixture('a/2', 'Anthropic', '2026-05-01T00:00:00Z'),
        descriptorFixture('d/1', 'DeepSeek', '2026-03-01T00:00:00Z'),
        descriptorFixture('n/1', 'Zeta', null),
        descriptorFixture('n/2', 'Alpha', null),
    ]);

    expect(array_map(fn (ModelFamily $f): array => $f->toArray(), $families))->toBe([
        ['name' => 'Anthropic', 'model_count' => 2, 'latest_release_at' => '2026-05-01T00:00:00Z'],
        ['name' => 'DeepSeek', 'model_count' => 1, 'latest_release_at' => '2026-03-01T00:00:00Z'],
        ['name' => 'Alpha', 'model_count' => 1, 'latest_release_at' => null],
        ['name' => 'Zeta', 'model_count' => 1, 'latest_release_at' => null],
    ]);
});

it('says which inputs a model accepts and exposes raw values to the API', function () {
    $model = descriptorFixture('a/1', 'Anthropic', null);

    expect($model->accepts(ModelInput::Image))->toBeTrue()
        ->and($model->accepts(ModelInput::Audio))->toBeFalse()
        ->and($model->toArray()['inputs'])->toBe(['text', 'image'])
        ->and($model->toArray()['context_length'])->toBe(128000)
        ->and($model->toArray()['tool_usage_7d'])->toBeNull();
});

it('reads a cached descriptor written before the outputs existed as text only, and round-trips the outputs', function () {
    $old = descriptorFixture('a/1', 'Anthropic', null)->toArray();
    unset($old['outputs']);

    expect(ModelDescriptor::fromArray($old)->outputs)->toBe([ModelOutput::Text])
        ->and(ModelDescriptor::fromArray([...$old, 'outputs' => ['text', 'audio']])->toArray()['outputs'])->toBe(['text', 'audio']);
});
