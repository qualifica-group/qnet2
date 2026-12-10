<?php

use App\Models\AiMessage;
use App\Models\Attachment;
use App\Services\AiAssistant\Catalog\ModelInput;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;

uses(RefreshDatabase::class);

beforeEach(function () {
    Storage::fake('local');
    aiapi_configure();
});

// REQUIREMENT CHANGED (ticket 20): the types no longer come from AI_ASSISTANT_ACCEPTED_MIMES but from the inputs of the main model
// (a local model with no vision lists only text), and sheets are always allowed. A local model never receives a type it did not declare.
it('AC-029: a model that lists no vision gets no image and no PDF: 422 before the provider is called', function () {
    aiapi_main_model_inputs([ModelInput::Text]);
    Http::fake();
    $user = aiapi_user();

    aiapi_send($user, aiapi_conversation($user), ['files' => [aiapi_pdf(), aiapi_png()]])
        ->assertStatus(422)
        ->assertJsonValidationErrors(['files.0', 'files.1']);

    Http::assertNothingSent();
    expect(AiMessage::query()->count())->toBe(0)
        ->and(Attachment::query()->count())->toBe(0);
});

it('AC-029: with no file allowed (max_files 0) any file is refused and the config endpoint says so', function () {
    aiapi_main_model_inputs([ModelInput::Text, ModelInput::Image]);
    config()->set('ai-assistant.max_files', 0);
    Http::fake();
    $user = aiapi_user();

    aiapi_send($user, aiapi_conversation($user), ['files' => [aiapi_png()]])
        ->assertStatus(422)
        ->assertJsonValidationErrors(['files']);

    Http::assertNothingSent();
    Sanctum::actingAs($user);
    $this->getJson('/api/ai-assistant/config')->assertOk()->assertJsonPath('data.limits.accepts_attachments', false);
});
