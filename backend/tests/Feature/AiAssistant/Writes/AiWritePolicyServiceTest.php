<?php

use App\Models\AiWritePolicySetting;
use App\Services\AiAssistant\Settings\AiWriteCeilings;
use App\Services\AiAssistant\Settings\AiWritePolicy;
use App\Services\AiAssistant\Settings\AiWritePolicyException;
use App\Services\AiAssistant\Settings\AiWritePolicyService;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function writeCeilings(?AiWritePolicy $policy = null): AiWriteCeilings
{
    return new AiWriteCeilings($policy ?? new AiWritePolicy);
}

it('gives the initial values of the contract when nothing is saved', function () {
    expect(app(AiWritePolicyService::class)->current())->toEqual(new AiWritePolicy)
        ->and(AiWritePolicySetting::query()->count())->toBe(0);
});

it('saves a policy below the ceilings and reads it back, in one row', function () {
    $service = app(AiWritePolicyService::class);
    $data = [...(new AiWritePolicy)->toArray(), 'gruppo_massimo' => 20, 'finestra_ms' => 120000];
    $data['soglia']['eliminazione'] = 0;

    $saved = $service->save($data, writeCeilings());
    $service->save($data, writeCeilings());

    expect($saved->maxGroup)->toBe(20)
        ->and($service->current())->toEqual($saved)
        ->and($service->current()->threshold['delete'])->toBe(0)
        ->and(AiWritePolicySetting::query()->count())->toBe(1);
});

it('refuses a value above a ceiling, naming the field, and saves nothing', function (array $change, string $field) {
    $data = array_replace_recursive((new AiWritePolicy)->toArray(), $change);

    try {
        app(AiWritePolicyService::class)->save($data, writeCeilings());
        $this->fail('Expected a refusal.');
    } catch (AiWritePolicyException $exception) {
        expect($exception->reason)->toBe(AiWritePolicyException::ABOVE_CEILING)
            ->and($exception->fields)->toBe([$field]);
    }
    expect(AiWritePolicySetting::query()->count())->toBe(0);
})->with([
    'threshold' => [['soglia' => ['creazione' => 11]], 'soglia.creazione'],
    'group' => [['gruppo_massimo' => 51], 'gruppo_massimo'],
    'hourly' => [['limite_ora' => ['eliminazione' => 11]], 'limite_ora.eliminazione'],
    'daily' => [['limite_giorno' => ['modifica' => 301]], 'limite_giorno.modifica'],
    'window' => [['finestra_ms' => 300001], 'finestra_ms'],
]);

it('lists every field above its ceiling', function () {
    $data = array_replace_recursive((new AiWritePolicy)->toArray(), ['gruppo_massimo' => 60, 'soglia' => ['modifica' => 99]]);

    try {
        app(AiWritePolicyService::class)->save($data, writeCeilings());
        $this->fail('Expected a refusal.');
    } catch (AiWritePolicyException $exception) {
        expect($exception->fields)->toEqualCanonicalizing(['gruppo_massimo', 'soglia.modifica']);
    }
});

it('refuses values out of the intervals and malformed objects with the invalid code', function (array $data) {
    expect(fn () => app(AiWritePolicyService::class)->save($data, writeCeilings()))
        ->toThrow(fn (AiWritePolicyException $e) => expect($e->reason)->toBe(AiWritePolicyException::INVALID));
})->with([
    'window under the minimum' => [[...(new AiWritePolicy)->toArray(), 'finestra_ms' => 59999]],
    'negative threshold' => [array_replace_recursive((new AiWritePolicy)->toArray(), ['soglia' => ['creazione' => -1]])],
    'group zero' => [[...(new AiWritePolicy)->toArray(), 'gruppo_massimo' => 0]],
    'string value' => [[...(new AiWritePolicy)->toArray(), 'gruppo_massimo' => '10']],
    'missing key' => [['finestra_ms' => 300000]],
]);

it('saves within the intervals when the ceilings are unknown, the connector reducing later', function () {
    $data = [...(new AiWritePolicy)->toArray(), 'gruppo_massimo' => 500];

    $saved = app(AiWritePolicyService::class)->save($data, new AiWriteCeilings(reason: AiWriteCeilings::REASON_UNREACHABLE));

    expect($saved->maxGroup)->toBe(500);
});

it('accepts a value equal to its ceiling', function () {
    $saved = app(AiWritePolicyService::class)->save((new AiWritePolicy)->toArray(), writeCeilings());

    expect($saved)->toEqual(new AiWritePolicy);
});
