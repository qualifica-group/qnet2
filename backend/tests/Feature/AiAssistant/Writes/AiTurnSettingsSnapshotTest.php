<?php

use App\Jobs\AiAssistant\ExpireAiPreview;
use App\Models\AiAssistantSetting;
use App\Models\AiOperatingParameterSetting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

beforeEach(function () {
    Storage::fake('local');
    aiapi_configure();
    Queue::fake([ExpireAiPreview::class]);
});

// Spec 0456: a turn runs with the settings it started with, the resume after a confirmation included.
it('goes on after the confirmation with the model and the parameters it started with, not the ones saved in the meantime', function () {
    AiOperatingParameterSetting::query()->create(['values' => ['agent.max_output_tokens' => 2000]]);
    [$turn] = aiapi_waiting_turn();
    AiAssistantSetting::query()->update(['model_id' => 'vendor/chosen-model']);
    AiOperatingParameterSetting::query()->update(['values' => json_encode(['agent.max_output_tokens' => 1000])]);

    aiapi_decide($turn, 'confirm')->assertStatus(202);

    [$first, $second] = aiapi_sent('chat/completions');
    expect($second['model'])->toBe($first['model'])->not->toBe('vendor/chosen-model')
        ->and($first['max_tokens'])->toBe(2000)
        ->and($second['max_tokens'])->toBe(2000)
        ->and($second['messages'][0])->toBe($first['messages'][0]);
});

it('keeps the master switch outside the snapshot: a turn that waited stops if the assistant was switched off meanwhile', function () {
    [$turn] = aiapi_waiting_turn();
    AiAssistantSetting::query()->update(['enabled' => false]);

    aiapi_decide($turn, 'confirm')->assertStatus(202);

    expect(aiapi_sent('chat/completions'))->toHaveCount(1)
        ->and($turn->fresh()->error_code->value)->toBe('switched_off');
});
