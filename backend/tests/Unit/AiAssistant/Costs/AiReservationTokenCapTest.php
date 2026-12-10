<?php

use App\Services\AiAssistant\Catalog\ModelDescriptor;
use App\Services\AiAssistant\Catalog\ModelInput;
use App\Services\AiAssistant\Catalog\ModelPrices;
use App\Services\AiAssistant\Costs\AiPriceCeiling;
use App\Services\AiAssistant\Costs\AiReservationTokenCap;

function capModel(?int $maxOutput, array $levels = ['high', 'low']): ModelDescriptor
{
    return new ModelDescriptor('acme/m', 'm', 'Acme', null, 128000, $maxOutput, [ModelInput::Text], $levels, 'low', false, true, new ModelPrices('1', '2'));
}

it('caps the reservation at the output tokens of the turn, reasoning included, whatever the level', function () {
    expect(AiReservationTokenCap::outputTokens(capModel(null), 4096))->toBe(4096)
        ->and(AiReservationTokenCap::outputTokens(capModel(65536), 4096))->toBe(4096)
        ->and(AiReservationTokenCap::outputTokens(capModel(null, []), 4096))->toBe(4096);
});

it('never exceeds what the model can produce', function () {
    expect(AiReservationTokenCap::outputTokens(capModel(2048), 4096))->toBe(2048);
});

it('prices the reservation with that cap', function () {
    $ceiling = new AiPriceCeiling('0.000001', '0.00001');
    $tokens = AiReservationTokenCap::outputTokens(capModel(null), 4096);

    expect($ceiling->upperBoundUsd(0, $tokens, 0))->toBe($ceiling->upperBoundUsd(0, 4096, 0));
});
