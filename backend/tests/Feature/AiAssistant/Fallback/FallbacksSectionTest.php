<?php

use App\Models\AiFallbackModel;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;

uses(RefreshDatabase::class);

// Spec "Catena delle riserve": the section saves the reserves through the same rules the chain uses.

beforeEach(function () {
    ais_fake_openrouter();
    Sanctum::actingAs(ais_super_admin());
});

function fallbacks_save(array $reserves)
{
    return test()->putJson('/api/ai-assistant/settings/fallbacks', ['reserves' => $reserves]);
}

it('reads the reserves in order and saves a new order', function () {
    fallbacks_save(['acme/text-pro', 'acme/vision'])->assertOk()
        ->assertJsonPath('data.sections.fallbacks.reserves', ['acme/text-pro', 'acme/vision']);

    fallbacks_save(['acme/vision', 'acme/text-pro'])->assertOk();

    expect(AiFallbackModel::query()->orderBy('position')->pluck('model_id')->all())->toBe(['acme/vision', 'acme/text-pro']);
    $this->getJson('/api/ai-assistant/settings')->assertJsonPath('data.sections.fallbacks.reserves', ['acme/vision', 'acme/text-pro']);
});

it('refuses with a fixed text on the position of each wrong reserve and saves nothing', function () {
    fallbacks_save(['acme/text-pro'])->assertOk();

    $errors = fallbacks_save(['acme/vision', 'acme/vision', 'deepseek/deepseek-v4-flash-0731', 'nobody/nothing'])
        ->assertUnprocessable()->json('errors');

    expect($errors['reserves.1'][0])->toBe(__('ai_fallback.duplicate'))
        ->and($errors['reserves.2'][0])->toBe(__('ai_fallback.same_as_main'))
        ->and($errors['reserves.3'][0])->toBe(__('ai_fallback.unknown_model'));

    expect(AiFallbackModel::query()->pluck('model_id')->all())->toBe(['acme/text-pro']);
});

it('refuses a fifth reserve', function () {
    fallbacks_save(['acme/text-pro', 'acme/vision', 'acme/no-tools', 'acme/image-out', 'acme/text-pro'])
        ->assertUnprocessable()->assertJsonValidationErrors(['reserves.4']);
});

it('refuses a reserve that does not accept the inputs of the main model', function () {
    $this->putJson('/api/ai-assistant/settings/model', ['model_id' => 'acme/vision'])->assertOk();

    fallbacks_save(['acme/text-pro'])->assertUnprocessable()->assertJsonValidationErrors(['reserves.0']);
});

it('answers 403 to anyone but the super-admin', function () {
    Sanctum::actingAs(User::factory()->create());

    fallbacks_save(['acme/text-pro'])->assertForbidden();
});
