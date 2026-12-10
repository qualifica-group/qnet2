<?php

use App\Models\AiAssistantSetting;
use App\Models\AiFallbackModel;
use App\Models\User;
use App\Services\AiAssistant\Fallback\ChainPosition;
use App\Services\AiAssistant\Fallback\FallbackChainService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Spatie\Activitylog\Models\Activity;

uses(RefreshDatabase::class);

// Code review of the spec "migliorie dell'assistente AI", stories 5 and 44: a key replaced or removed and a
// reserve list saved leave one row in the activity log, with the author and never a value of a key.

const ACTIVITY_FAKE_KEY = 'sk-ant-FAKE-SECRET-abcdwxyz';

beforeEach(function () {
    ais_fake_openrouter();
    $this->admin = ais_super_admin();
    Sanctum::actingAs($this->admin);
});

it('writes one row for each key changed or removed, with the service and the author and nothing of the key', function () {
    $this->putJson('/api/ai-assistant/service-keys/anthropic', ['api_key' => ACTIVITY_FAKE_KEY])->assertOk();
    $this->putJson('/api/ai-assistant/service-keys/anthropic', ['api_key' => ''])->assertUnprocessable();
    $this->deleteJson('/api/ai-assistant/service-keys/anthropic')->assertOk();

    $rows = Activity::query()->whereIn('event', ['key_changed', 'key_removed'])->orderBy('id')->get();

    expect($rows->map(fn (Activity $row) => [$row->event, $row->properties['service'], $row->causer_id])->all())
        ->toBe([['key_changed', 'anthropic', $this->admin->id], ['key_removed', 'anthropic', $this->admin->id]])
        ->and(json_encode(Activity::query()->get()->toArray()))->not->toContain('FAKE-SECRET')->not->toContain('wxyz');
});

it('writes one row for each reserve list saved, with the positions before and after, level and provider included', function () {
    $position = fn (string $id, ?string $level = null) => ['model_id' => $id, 'reasoning_effort' => $level, 'preferred_provider' => null];
    $save = fn (array $positions) => $this->putJson('/api/ai-assistant/settings/chain', ['positions' => $positions])->assertOk();
    $main = ['model_id' => 'deepseek/deepseek-v4-flash-0731'];

    $save([$main, $position('acme/text-pro'), $position('acme/vision')]);
    $save([$main, $position('acme/vision')]);
    $save([$main, $position('acme/vision')]);
    app(FallbackChainService::class)->replacePositions([new ChainPosition('acme/vision', 'high')], $this->admin);

    $rows = Activity::query()->where('event', 'fallbacks_changed')->orderBy('id')->get();

    expect($rows->map(fn (Activity $row) => [$row->properties['before'], $row->properties['after'], $row->causer_id])->all())->toBe([
        [[], [$position('acme/text-pro'), $position('acme/vision')], $this->admin->id],
        [[$position('acme/text-pro'), $position('acme/vision')], [$position('acme/vision')], $this->admin->id],
        [[$position('acme/vision')], [$position('acme/vision', 'high')], $this->admin->id],
    ])->and(Activity::query()->where('subject_type', (new AiFallbackModel)->getMorphClass())->count())->toBe(0);
});

it('writes a reserve row when a change of service clears the list', function () {
    AiFallbackModel::query()->create(['position' => 1, 'model_id' => 'acme/text-pro']);

    $this->putJson('/api/ai-assistant/settings/service', ['service' => 'anthropic'])->assertOk();

    expect(Activity::query()->where('event', 'fallbacks_changed')->first()->properties['after'])->toBe([])
        ->and(AiAssistantSetting::query()->first()->service)->toBe('anthropic')
        ->and(User::query()->count())->toBe(1);
});
