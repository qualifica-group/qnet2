<?php

use App\Enums\AiService;
use App\Models\AiAssistantSetting;
use App\Models\AiEmptyScreenSetting;
use App\Models\AiFallbackModel;
use App\Models\AiInstructionSection;
use App\Models\AiOperatingParameterSetting;
use App\Models\AiWritePolicySetting;
use App\Services\AiAssistant\Fallback\ChainPosition;
use App\Services\AiAssistant\Instructions\AiStartingInstructions;
use App\Services\AiAssistant\Settings\AiAssistantSettingsService;
use App\Services\AiAssistant\Settings\AiWritePolicy;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;

uses(RefreshDatabase::class);

// Spec 0456: with the new tables empty, the snapshot behaves as the assistant does today.
it('gives the snapshot of today when no new table has a row', function () {
    config(['ai-assistant.floating_enabled' => true, 'ai-assistant.page_enabled' => false]);

    $settings = app(AiAssistantSettingsService::class)->forTurn();

    expect($settings->service)->toBe(AiService::OpenRouter)
        ->and($settings->chain())->toEqual([new ChainPosition($settings->modelId)])
        ->and($settings->reserves)->toBe([])
        ->and($settings->reasoningEffort)->toBeNull()
        ->and($settings->preferredProviders)->toBe([])
        // REQUIREMENT CHANGED (tickets 15, 16): the sort had no effect and its column is gone
        ->and($settings->routing)->not->toHaveKey('sort')
        ->and(Schema::hasColumn('ai_assistant_settings', 'routing_sort'))->toBeFalse()
        ->and($settings->writePolicy)->toEqual(new AiWritePolicy)
        ->and($settings->operatingParameters->overrides())->toBe([])
        ->and($settings->operatingParameters->get('agent.max_model_calls'))->toBe(config('ai-assistant.agent.max_model_calls'))
        ->and($settings->instructionSections->compose())->toBe(AiStartingInstructions::text())
        ->and($settings->emptyScreen->suggestions)->toHaveCount(3)
        ->and($settings->surfaces->floatingEnabled)->toBeTrue()
        ->and($settings->surfaces->pageEnabled)->toBeFalse();
});

it('reads the saved values of the new tables', function () {
    AiAssistantSetting::query()->delete();
    app(AiAssistantSettingsService::class)->current()->update(['service' => 'anthropic', 'reasoning_effort' => 'high', 'preferred_providers' => ['Fireworks'], 'page_enabled' => true]);
    AiFallbackModel::query()->create(['position' => 2, 'model_id' => 'b']);
    AiFallbackModel::query()->create(['position' => 1, 'model_id' => 'a', 'reasoning_effort' => 'low', 'preferred_providers' => ['Acme']]);
    AiOperatingParameterSetting::query()->create(['values' => ['agent.max_model_calls' => 3]]);
    AiInstructionSection::query()->delete();
    AiInstructionSection::query()->create(['section' => 'role', 'content' => 'Solo ruolo']);
    AiEmptyScreenSetting::query()->create(['locale' => app()->getLocale(), 'text' => 'Ciao', 'suggestions' => ['uno', 'due', 'tre']]);
    AiWritePolicySetting::query()->create([
        'threshold_create' => 1, 'threshold_modify' => 2, 'threshold_delete' => 3,
        'hour_limit_create' => 4, 'hour_limit_modify' => 5, 'hour_limit_delete' => 6,
        'day_limit_create' => 7, 'day_limit_modify' => 8, 'day_limit_delete' => 9,
        'window_ms' => 120000, 'max_group' => 20,
    ]);

    $settings = app(AiAssistantSettingsService::class)->forTurn();

    expect($settings->service)->toBe(AiService::Anthropic)
        ->and($settings->reserves)->toEqual([new ChainPosition('a', 'low', ['Acme']), new ChainPosition('b')])
        ->and($settings->reasoningEffort)->toBe('high')
        ->and($settings->preferredProviders)->toBe(['Fireworks'])
        ->and($settings->operatingParameters->get('agent.max_model_calls'))->toBe(3)
        ->and($settings->instructionSections->all())->toBe(['role' => 'Solo ruolo'])
        ->and($settings->emptyScreen->suggestions)->toBe(['uno', 'due', 'tre'])
        ->and($settings->surfaces->pageEnabled)->toBeTrue()
        ->and($settings->writePolicy->toArray()['soglia'])->toBe(['creazione' => 1, 'modifica' => 2, 'eliminazione' => 3])
        ->and($settings->writePolicy->toArray()['limite_giorno'])->toBe(['creazione' => 7, 'modifica' => 8, 'eliminazione' => 9])
        ->and($settings->writePolicy->windowMs)->toBe(120000)
        ->and($settings->writePolicy->maxGroup)->toBe(20);
});
