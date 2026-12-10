<?php

declare(strict_types=1);

use App\Services\AiAssistant\Agent\NeutralHistory;
use App\Services\AiAssistant\Model\NeutralMessage;
use App\Services\AiAssistant\Model\NeutralRole;
use App\Services\AiAssistant\Model\TextPart;
use App\Services\AiAssistant\Model\ToolCallPart;

it('keeps the provider state of the assistant message through the saved turn state, unchanged', function (array $state) {
    $history = [
        NeutralMessage::user('Ciao'),
        new NeutralMessage(NeutralRole::Assistant, [new TextPart('ok'), new ToolCallPart('call_1', 'run', '{}')], $state),
    ];

    $restored = NeutralHistory::fromArray(json_decode(json_encode(NeutralHistory::toArray($history)), true));

    expect($restored[1]->providerState)->toBe($state);
})->with([
    'anthropic thinking blocks' => [['anthropic' => ['thinking' => [
        ['type' => 'thinking', 'thinking' => 'a', 'signature' => 'SIG=='],
        ['type' => 'redacted_thinking', 'data' => 'ENC=='],
    ]]]],
    'openai output items' => [['openai' => [
        ['type' => 'reasoning', 'id' => 'rs_1', 'encrypted_content' => 'ENC==', 'summary' => []],
        ['type' => 'function_call', 'id' => 'fc_1', 'call_id' => 'call_1', 'name' => 'run', 'arguments' => '{}'],
    ]]],
]);
