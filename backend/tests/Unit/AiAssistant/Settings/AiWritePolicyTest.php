<?php

use App\Services\AiAssistant\Settings\AiWritePolicy;

// The contract fixed on 10/12/2026 between QNET2 and the connector: Italian keys, integers only.
const WRITE_POLICY_CONTRACT = [
    'soglia' => ['creazione' => 10, 'modifica' => 10, 'eliminazione' => 10],
    'finestra_ms' => 300000,
    'gruppo_massimo' => 50,
    'limite_ora' => ['creazione' => 100, 'modifica' => 100, 'eliminazione' => 10],
    'limite_giorno' => ['creazione' => 300, 'modifica' => 300, 'eliminazione' => 30],
];

it('starts from the initial values of the contract', function () {
    expect((new AiWritePolicy)->toArray())->toBe(WRITE_POLICY_CONTRACT);
});

it('serialises to the header as the JSON object of the contract, under the size limit', function () {
    $header = (new AiWritePolicy)->toHeader();

    expect(json_decode($header, true))->toBe(WRITE_POLICY_CONTRACT)
        ->and(strlen($header))->toBeLessThanOrEqual(AiWritePolicy::MAX_HEADER_BYTES)
        ->and(AiWritePolicy::HEADER)->toBe('x-assistant-write-policy');
});

it('reads back what it wrote', function () {
    $policy = AiWritePolicy::fromJson((new AiWritePolicy)->toHeader());

    expect($policy)->toEqual(new AiWritePolicy);
});

it('rejects a malformed policy', function (string $json) {
    AiWritePolicy::fromJson($json);
})->with([
    'not json' => ['{'],
    'not an object' => ['[1]'],
    'missing key' => [json_encode(array_diff_key(WRITE_POLICY_CONTRACT, ['gruppo_massimo' => 1]))],
    'extra key' => [json_encode(WRITE_POLICY_CONTRACT + ['altro' => 1])],
    'extra class' => [json_encode(['soglia' => WRITE_POLICY_CONTRACT['soglia'] + ['x' => 1]] + WRITE_POLICY_CONTRACT)],
    'missing class' => [json_encode(['soglia' => ['creazione' => 1, 'modifica' => 1]] + WRITE_POLICY_CONTRACT)],
    'string number' => [json_encode(['finestra_ms' => '300000'] + WRITE_POLICY_CONTRACT)],
    'float' => [json_encode(['gruppo_massimo' => 50.5] + WRITE_POLICY_CONTRACT)],
    'bool' => [json_encode(['gruppo_massimo' => true] + WRITE_POLICY_CONTRACT)],
    'window under' => [json_encode(['finestra_ms' => 59999] + WRITE_POLICY_CONTRACT)],
    'window over' => [json_encode(['finestra_ms' => 3600001] + WRITE_POLICY_CONTRACT)],
    'group zero' => [json_encode(['gruppo_massimo' => 0] + WRITE_POLICY_CONTRACT)],
    'negative threshold' => [json_encode(['soglia' => ['creazione' => -1, 'modifica' => 0, 'eliminazione' => 0]] + WRITE_POLICY_CONTRACT)],
])->throws(InvalidArgumentException::class);

it('accepts the lowest values of every range', function () {
    $policy = AiWritePolicy::fromArray([
        'soglia' => ['creazione' => 0, 'modifica' => 0, 'eliminazione' => 0],
        'finestra_ms' => 60000,
        'gruppo_massimo' => 1,
        'limite_ora' => ['creazione' => 0, 'modifica' => 0, 'eliminazione' => 0],
        'limite_giorno' => ['creazione' => 0, 'modifica' => 0, 'eliminazione' => 0],
    ]);

    expect($policy->windowMs)->toBe(60000)->and($policy->maxGroup)->toBe(1);
});

it('refuses a value that does not fit the unsigned integer column of the table (judge round 2, B3-6)', function () {
    expect(fn () => new AiWritePolicy(maxGroup: 4_294_967_296))->toThrow(InvalidArgumentException::class)
        ->and((new AiWritePolicy(maxGroup: 4_294_967_295))->maxGroup)->toBe(4_294_967_295);
});
