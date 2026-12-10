<?php

use App\Models\AiAssistantSetting;
use App\Models\AiFallbackModel;
use App\Models\User;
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
    $this->putJson('/api/ai-assistant/settings/service', ['api_keys' => ['anthropic' => ACTIVITY_FAKE_KEY]])->assertOk();
    $this->putJson('/api/ai-assistant/settings/service', ['api_keys' => ['anthropic' => '']])->assertOk();
    $this->putJson('/api/ai-assistant/settings/service', ['remove_api_keys' => ['anthropic']])->assertOk();

    $rows = Activity::query()->whereIn('event', ['key_changed', 'key_removed'])->orderBy('id')->get();

    expect($rows->map(fn (Activity $row) => [$row->event, $row->properties['service'], $row->causer_id])->all())
        ->toBe([['key_changed', 'anthropic', $this->admin->id], ['key_removed', 'anthropic', $this->admin->id]])
        ->and(json_encode(Activity::query()->get()->toArray()))->not->toContain('FAKE-SECRET')->not->toContain('wxyz');
});

it('writes one row for each reserve list saved, with the ids before and after', function () {
    $this->putJson('/api/ai-assistant/settings/fallbacks', ['reserves' => ['acme/text-pro', 'acme/vision']])->assertOk();
    $this->putJson('/api/ai-assistant/settings/fallbacks', ['reserves' => ['acme/vision']])->assertOk();
    $this->putJson('/api/ai-assistant/settings/fallbacks', ['reserves' => ['acme/vision']])->assertOk();

    $rows = Activity::query()->where('event', 'fallbacks_changed')->orderBy('id')->get();

    expect($rows->map(fn (Activity $row) => [$row->properties['before'], $row->properties['after'], $row->causer_id])->all())->toBe([
        [[], ['acme/text-pro', 'acme/vision'], $this->admin->id],
        [['acme/text-pro', 'acme/vision'], ['acme/vision'], $this->admin->id],
    ])->and(Activity::query()->where('subject_type', (new AiFallbackModel)->getMorphClass())->count())->toBe(0);
});

it('writes a reserve row when a change of service clears the list', function () {
    AiFallbackModel::query()->create(['position' => 1, 'model_id' => 'acme/text-pro']);

    $this->putJson('/api/ai-assistant/settings/service', ['service' => 'anthropic'])->assertOk();

    expect(Activity::query()->where('event', 'fallbacks_changed')->first()->properties['after'])->toBe([])
        ->and(AiAssistantSetting::query()->first()->service)->toBe('anthropic')
        ->and(User::query()->count())->toBe(1);
});
