<?php

use App\Services\AiAssistant\Catalog\ModelInput;
use App\Services\AiAssistant\Model\AttachmentPart;
use App\Services\AiAssistant\Model\ModelFailureKind;
use App\Services\AiAssistant\Model\NeutralMessage;
use App\Services\AiAssistant\Model\NeutralRole;
use App\Services\AiAssistant\Model\TextPart;
use App\Services\AiAssistant\Model\ToolCallPart;
use App\Services\AiAssistant\Model\ToolResultPart;

it('keeps each kind of part on its side of the conversation', function () {
    $assistant = new NeutralMessage(NeutralRole::Assistant, [new TextPart('ok'), new ToolCallPart('c1', 'list_records', '{}')]);
    $user = new NeutralMessage(NeutralRole::User, [new ToolResultPart('c1', '[]'), new AttachmentPart(ModelInput::Image, 'image/png', 'a.png', 'AAAA')]);

    expect($assistant->parts)->toHaveCount(2)->and($user->parts)->toHaveCount(2);
});

it('refuses a part on the wrong side', function (NeutralRole $role, array $parts) {
    new NeutralMessage($role, $parts);
})->with([
    'tool call from the user' => [NeutralRole::User, [new ToolCallPart('c1', 'x', '{}')]],
    'tool result from the assistant' => [NeutralRole::Assistant, [new ToolResultPart('c1', '')]],
    'attachment from the assistant' => [NeutralRole::Assistant, [new AttachmentPart(ModelInput::Document, 'application/pdf', 'a.pdf', 'AAAA')]],
])->throws(InvalidArgumentException::class);

it('does not take plain text as an attachment', function () {
    new AttachmentPart(ModelInput::Text, 'text/plain', 'a.txt', 'AAAA');
})->throws(InvalidArgumentException::class);

it('moves to the next model only after an outage', function () {
    expect(ModelFailureKind::Outage->movesToNextModel())->toBeTrue()
        ->and(ModelFailureKind::KeyRejected->movesToNextModel())->toBeFalse()
        ->and(ModelFailureKind::BadRequest->movesToNextModel())->toBeFalse();
});
