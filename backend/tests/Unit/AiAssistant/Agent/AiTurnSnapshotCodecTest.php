<?php

use App\Enums\AiService;
use App\Services\AiAssistant\Agent\AiEffectiveSettingsCodec;
use App\Services\AiAssistant\Agent\NeutralHistory;
use App\Services\AiAssistant\Catalog\ModelInput;
use App\Services\AiAssistant\Fallback\ChainPosition;
use App\Services\AiAssistant\Model\AttachmentPart;
use App\Services\AiAssistant\Model\NeutralMessage;
use App\Services\AiAssistant\Model\NeutralRole;
use App\Services\AiAssistant\Model\TextPart;
use App\Services\AiAssistant\Model\ToolCallPart;
use App\Services\AiAssistant\Model\ToolResultPart;
use App\Services\AiAssistant\Settings\AiEffectiveSettings;
use App\Services\AiAssistant\Settings\AiEmptyScreen;
use App\Services\AiAssistant\Settings\AiInstructionSections;
use App\Services\AiAssistant\Settings\AiOperatingParameters;
use App\Services\AiAssistant\Settings\AiSurfaces;
use App\Services\AiAssistant\Settings\AiWritePolicy;
use Tests\TestCase;

uses(TestCase::class);

// Seam: the saved state of a turn that waits for a confirmation. What goes in comes out the same.

function snapshot_settings(): AiEffectiveSettings
{
    return new AiEffectiveSettings(
        enabled: true, modelId: 'vendor/main',
        routing: ['zdr' => true, 'data_collection' => 'deny', 'require_parameters' => true, 'sort' => 'throughput'],
        spendCapPersonUsd: '5.00', spendCapTotalUsd: null, service: AiService::Anthropic,
        reserves: [new ChainPosition('vendor/second', 'low', ['beta', 'gamma']), new ChainPosition('vendor/third')], reasoningEffort: 'high', preferredProviders: ['acme', 'delta'],
        writePolicy: new AiWritePolicy(['create' => 3, 'modify' => 4, 'delete' => 5], 120_000, 20, ['create' => 1, 'modify' => 2, 'delete' => 3], ['create' => 4, 'modify' => 5, 'delete' => 6]),
        operatingParameters: new AiOperatingParameters(['agent.max_model_calls' => 7, 'memory.bytes_per_token' => 2.5]),
        instructionSections: new AiInstructionSections(['role' => 'A role', 'format' => 'A format']),
        emptyScreen: new AiEmptyScreen('Hello', ['One', 'Two', 'Three']),
        surfaces: new AiSurfaces(true, false),
    );
}

it('gives the same settings back after the JSON of the saved state', function () {
    $settings = snapshot_settings();

    $back = AiEffectiveSettingsCodec::fromArray(json_decode(json_encode(AiEffectiveSettingsCodec::toArray($settings)), true));

    expect($back)->toEqual($settings)
        ->and($back->operatingParameters->get('agent.max_model_calls'))->toBe(7)
        ->and($back->chain())->toEqual([new ChainPosition('vendor/main', 'high', ['acme', 'delta']), new ChainPosition('vendor/second', 'low', ['beta', 'gamma']), new ChainPosition('vendor/third')]);
});

it('gives back the settings without an empty screen', function () {
    $settings = new AiEffectiveSettings(true, 'm', ['zdr' => false, 'data_collection' => 'allow', 'require_parameters' => false, 'sort' => 'price'], null, null);

    expect(AiEffectiveSettingsCodec::fromArray(AiEffectiveSettingsCodec::toArray($settings)))->toEqual($settings);
});

it('has a line for every field of the snapshot, so a new field is never lost across the wait', function () {
    $fields = array_map(fn (ReflectionParameter $parameter): string => $parameter->getName(), (new ReflectionClass(AiEffectiveSettings::class))->getConstructor()->getParameters());
    $saved = array_keys(AiEffectiveSettingsCodec::toArray(snapshot_settings()));

    expect($saved)->toHaveCount(count($fields))
        ->and(array_map(fn (string $key): string => str_replace('_', '', $key), $saved))
        ->toEqualCanonicalizing(array_map(fn (string $field): string => strtolower($field), $fields));
});

it('reads a snapshot saved before the reserves had their own level and provider', function () {
    $old = AiEffectiveSettingsCodec::toArray(snapshot_settings());
    unset($old['reserves']);
    $old['fallback_model_ids'] = ['vendor/second', 'vendor/third'];

    $back = AiEffectiveSettingsCodec::fromArray(json_decode(json_encode($old), true));

    expect($back->reserves)->toEqual([new ChainPosition('vendor/second'), new ChainPosition('vendor/third')]);
});

it('reads a snapshot saved with a single provider, on the main model and on the reserves (spec 0458)', function () {
    $old = AiEffectiveSettingsCodec::toArray(snapshot_settings());
    unset($old['preferred_providers']);
    $old['preferred_provider'] = 'acme';
    $old['reserves'] = [
        ['model_id' => 'vendor/second', 'reasoning_effort' => 'low', 'preferred_provider' => 'beta'],
        ['model_id' => 'vendor/third', 'reasoning_effort' => null, 'preferred_provider' => null],
    ];

    $back = AiEffectiveSettingsCodec::fromArray(json_decode(json_encode($old), true));

    expect($back->chain())->toEqual([new ChainPosition('vendor/main', 'high', ['acme']), new ChainPosition('vendor/second', 'low', ['beta']), new ChainPosition('vendor/third')]);
});

it('keeps the history of a turn through JSON, every kind of part and the state of the service', function () {
    $messages = [
        NeutralMessage::user('hi'),
        new NeutralMessage(NeutralRole::Assistant, [new TextPart('ok'), new ToolCallPart('c1', 'list_records', '{"a":1}')], ['reasoning_details' => [['type' => 'reasoning.text', 'index' => 0]]]),
        new NeutralMessage(NeutralRole::User, [new ToolResultPart('c1', '[]', true), new AttachmentPart(ModelInput::Image, 'image/png', 'a.png', 'AAAA')]),
    ];

    expect(NeutralHistory::fromArray(json_decode(json_encode(NeutralHistory::toArray($messages)), true)))->toEqual($messages);
});

it('joins the results that follow each other in one person message, and starts a new one after anything else', function () {
    $messages = [new NeutralMessage(NeutralRole::Assistant, [new ToolCallPart('a', 'x', '{}'), new ToolCallPart('b', 'x', '{}')])];

    $messages = NeutralHistory::withResult($messages, new ToolResultPart('a', '1'));
    $messages = NeutralHistory::withResult($messages, new ToolResultPart('b', '2'));

    expect($messages)->toHaveCount(2)
        ->and(array_map(fn (ToolResultPart $part): string => $part->callId, $messages[1]->parts))->toBe(['a', 'b']);
});
