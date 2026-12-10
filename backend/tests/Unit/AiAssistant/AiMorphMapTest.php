<?php

use App\Models\AiMessage;
use App\Models\AiServiceCredential;
use Illuminate\Database\Eloquent\Relations\Relation;
use Tests\TestCase;

uses(TestCase::class);

// The assistant's morph aliases are registered by its own provider and the application map stays enforced.

it('resolves the morph aliases of the assistant models and keeps the application map', function () {
    expect(Relation::getMorphedModel('ai_message'))->toBe(AiMessage::class)
        ->and(Relation::getMorphedModel('ai_service_credential'))->toBe(AiServiceCredential::class)
        ->and(Relation::getMorphedModel('user'))->not->toBeNull()
        ->and(fn () => (new AiMessage)->getMorphClass())->not->toThrow(Throwable::class);
});
