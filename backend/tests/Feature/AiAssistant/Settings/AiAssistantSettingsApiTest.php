<?php

use App\Models\AiAssistantSetting;
use App\Models\AiInstructionSection;
use App\Models\User;
use App\Services\AiAssistant\Instructions\AiStartingInstructions;
use App\Services\AiAssistant\Settings\AiInstructionSections;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Laravel\Sanctum\Sanctum;
use Spatie\Activitylog\Models\Activity;
use Spatie\Permission\Models\Permission;

uses(RefreshDatabase::class);

// REQUIREMENT CHANGED (spec 0456, ticket 03): the settings are read as a set of sections and saved one section
// at a time, `PUT /api/ai-assistant/settings/{section}`. The values and the rules of each field are the same as before.

const AIS_SECTION_KEYS = [
    'general', 'service', 'model', 'fallbacks', 'reasoning', 'provider', 'routing',
    'instructions', 'empty_screen', 'writes', 'advanced',
];

const AIS_PLACEHOLDER_KEYS = ['service', 'provider', 'fallbacks', 'reasoning', 'empty_screen', 'writes', 'advanced'];

it('AC-002: answers 403 to every non super-admin, even with every permission, and 401 anonymous', function () {
    $this->getJson('/api/ai-assistant/settings')->assertUnauthorized();

    $user = User::factory()->create();
    $user->givePermissionTo(Permission::findOrCreate('ai-assistant.use'));
    Sanctum::actingAs($user);

    $this->getJson('/api/ai-assistant/settings')->assertForbidden();
    $this->putJson('/api/ai-assistant/settings/general', ['enabled' => false])->assertForbidden();
    $this->getJson('/api/ai-assistant/models')->assertForbidden();
    $this->getJson('/api/ai-assistant/models/providers?model_id=acme/text-pro')->assertForbidden();
    expect(AiAssistantSetting::query()->count())->toBe(0);
});

it('GET settings answers the sections in order, with the initial values and the seven-part instructions', function () {
    ais_fake_openrouter();
    Sanctum::actingAs(ais_super_admin());

    $response = $this->getJson('/api/ai-assistant/settings')->assertOk();
    $sections = $response->json('data.sections');

    expect(array_keys($sections))->toBe(AIS_SECTION_KEYS)
        ->and(array_keys($sections['general']))->toBe(['enabled', 'spend_cap_person_usd', 'spend_cap_total_usd'])
        ->and($sections['general']['enabled'])->toBeTrue()
        ->and($sections['model'])->toBe(['model_id' => 'deepseek/deepseek-v4-flash-0731'])
        ->and($sections['routing'])->toBe(['zdr' => true, 'data_collection' => 'deny', 'require_parameters' => true, 'sort' => 'throughput'])
        ->and($sections['instructions']['instructions_max_chars'])->toBeInt()->toBeGreaterThan(1000)
        ->and($sections['instructions'])->not->toHaveKey('instructions')
        ->and(array_keys($sections['instructions']['instruction_sections']))->toBe(AiInstructionSections::KEYS)
        ->and($sections['instructions']['instruction_sections'])->toBe(AiStartingInstructions::sections()->all())
        ->and($response->json('data.updated_by'))->toBeNull()
        ->and($response->json('data.updated_at'))->toBeNull();

    expect(AiInstructionSection::query()->count())->toBe(7);
    expect(json_encode($response->json()))->not->toContain(AIS_FAKE_KEY);
});

it('GET settings registers every placeholder section, each an empty object in the JSON', function () {
    ais_fake_openrouter();
    Sanctum::actingAs(ais_super_admin());

    $body = $this->getJson('/api/ai-assistant/settings')->assertOk()->getContent();
    $sections = json_decode($body, true)['data']['sections'];

    foreach (array_diff(AIS_PLACEHOLDER_KEYS, ['service']) as $key) {
        expect($sections[$key])->toBe([]);
        expect($body)->toContain('"'.$key.'":{}');
    }
});

it('reports the key as present or absent in the service section, never its value', function () {
    ais_fake_openrouter();
    Sanctum::actingAs(ais_super_admin());

    $this->getJson('/api/ai-assistant/settings')->assertOk()->assertJsonPath('data.sections.service.openrouter_key_present', true);

    config()->set('ai-assistant.openrouter.api_key', null);
    $this->getJson('/api/ai-assistant/settings')->assertOk()->assertJsonPath('data.sections.service.openrouter_key_present', false);
});

it('AC-014: PUT of a section saves it, records author and date in the activity log and exposes updated_by', function () {
    ais_fake_openrouter();
    $admin = ais_super_admin();
    Sanctum::actingAs($admin);
    $this->getJson('/api/ai-assistant/settings')->assertOk();

    $this->putJson('/api/ai-assistant/settings/general', [
        'enabled' => false, 'spend_cap_person_usd' => '5.50', 'spend_cap_total_usd' => null,
    ])->assertOk()
        ->assertJsonPath('data.sections.general.enabled', false)
        ->assertJsonPath('data.sections.general.spend_cap_person_usd', '5.50')
        ->assertJsonPath('data.sections.general.spend_cap_total_usd', null)
        ->assertJsonPath('data.updated_by.id', $admin->id)
        ->assertJsonPath('data.updated_by.name', 'Ada Admin');

    $this->putJson('/api/ai-assistant/settings/model', ['model_id' => 'acme/text-pro'])->assertOk()
        ->assertJsonPath('data.sections.model.model_id', 'acme/text-pro');
    $this->putJson('/api/ai-assistant/settings/instructions', ['instruction_sections' => ['role' => 'Rispondi sempre in modo breve.']])->assertOk()
        ->assertJsonPath('data.sections.instructions.instruction_sections.role', 'Rispondi sempre in modo breve.');
    $this->putJson('/api/ai-assistant/settings/routing', [
        'zdr' => false, 'data_collection' => 'allow', 'require_parameters' => false, 'sort' => 'price',
    ])->assertOk()->assertJsonPath('data.sections.routing.sort', 'price');

    $activities = Activity::query()->where('subject_type', (new AiAssistantSetting)->getMorphClass())->where('event', 'updated')->orderBy('id')->get();
    $sectionActivity = Activity::query()->where('subject_type', (new AiInstructionSection)->getMorphClass())->where('event', 'updated')->sole();
    expect($activities)->toHaveCount(3)
        ->and($activities->every(fn ($activity) => $activity->causer_id === $admin->id && $activity->created_at !== null))->toBeTrue()
        ->and($activities[1]->properties['attributes']['model_id'])->toBe('acme/text-pro')
        ->and($sectionActivity->causer_id)->toBe($admin->id)
        ->and($sectionActivity->properties['attributes']['content'])->toBe('Rispondi sempre in modo breve.')
        ->and(json_encode(Activity::query()->get()->toArray()))->not->toContain(AIS_FAKE_KEY);
});

it('PUT of a section changes only the fields of that section', function () {
    ais_fake_openrouter();
    Sanctum::actingAs(ais_super_admin());
    $before = $this->getJson('/api/ai-assistant/settings')->assertOk()->json('data.sections');

    $after = $this->putJson('/api/ai-assistant/settings/general', ['enabled' => false, 'model_id' => 'acme/text-pro', 'sort' => 'price'])
        ->assertOk()->json('data.sections');

    expect($after['general']['enabled'])->toBeFalse()
        ->and($after['model'])->toBe($before['model'])
        ->and($after['routing'])->toBe($before['routing'])
        ->and($after['instructions'])->toBe($before['instructions']);
});

it('PUT of an unknown section answers 404 and writes nothing', function () {
    ais_fake_openrouter();
    Sanctum::actingAs(ais_super_admin());

    $this->putJson('/api/ai-assistant/settings/nowhere', ['enabled' => false])->assertNotFound();
    expect(AiAssistantSetting::query()->count())->toBe(0);
});

it('AC-014: PUT rejects a model outside the filtered list with the fixed text and writes nothing', function () {
    ais_fake_openrouter();
    Sanctum::actingAs(ais_super_admin());
    $this->getJson('/api/ai-assistant/settings')->assertOk();

    foreach (['acme/image-out', 'acme/no-tools', 'nobody/unknown'] as $modelId) {
        $this->putJson('/api/ai-assistant/settings/model', ['model_id' => $modelId])
            ->assertUnprocessable()->assertJsonValidationErrors('model_id')
            ->assertJsonPath('errors.model_id.0', 'The selected model is not available.');
    }
    expect(AiAssistantSetting::query()->first()->model_id)->toBe('deepseek/deepseek-v4-flash-0731');
});

it('PUT validates each section with its own rules and answers the fixed text for rejected values', function () {
    ais_fake_openrouter();
    Sanctum::actingAs(ais_super_admin());
    $max = (int) config('ai-assistant.settings.instructions_max_chars');

    $this->putJson('/api/ai-assistant/settings/instructions', ['instruction_sections' => ['role' => str_repeat('a', $max + 1)]])
        ->assertUnprocessable()->assertJsonValidationErrors('instruction_sections.role')
        ->assertJsonPath('message', 'The settings values are not valid.');
    $this->putJson('/api/ai-assistant/settings/general', ['spend_cap_person_usd' => '-1'])
        ->assertUnprocessable()->assertJsonValidationErrors('spend_cap_person_usd')
        ->assertJsonPath('message', 'The settings values are not valid.');
    $this->putJson('/api/ai-assistant/settings/routing', ['sort' => 'random', 'data_collection' => 'maybe'])
        ->assertUnprocessable()->assertJsonValidationErrors(['sort', 'data_collection']);
});

it('PUT keeps the saved model without asking OpenRouter, so the switch works while it is down', function () {
    ais_fake_openrouter(Http::response('boom', 500));
    Sanctum::actingAs(ais_super_admin());

    $this->putJson('/api/ai-assistant/settings/general', ['enabled' => false])
        ->assertOk()->assertJsonPath('data.sections.general.enabled', false);
    Http::assertNothingSent();
});

it('PUT of a changed model answers 503 with the fixed text when OpenRouter is down', function () {
    ais_fake_openrouter(Http::response('boom', 500));
    Sanctum::actingAs(ais_super_admin());

    $this->putJson('/api/ai-assistant/settings/model', ['model_id' => 'acme/text-pro'])
        ->assertStatus(503)->assertJsonPath('message', 'The model list is not available. Try again later.');
});

it('PUT of a placeholder section is accepted and changes nothing', function () {
    ais_fake_openrouter();
    Sanctum::actingAs(ais_super_admin());
    $before = $this->getJson('/api/ai-assistant/settings')->assertOk()->json('data.sections');

    foreach (AIS_PLACEHOLDER_KEYS as $key) {
        $this->putJson('/api/ai-assistant/settings/'.$key, ['anything' => 'ignored'])->assertOk();
    }

    expect($this->getJson('/api/ai-assistant/settings')->json('data.sections'))->toBe($before);
});

it('PUT instructions saves one section, restores one or all, refuses an unknown section or the old field', function () {
    ais_fake_openrouter();
    Sanctum::actingAs(ais_super_admin());
    $starting = AiStartingInstructions::sections()->all();
    $url = '/api/ai-assistant/settings/instructions';

    $this->putJson($url, ['instruction_sections' => ['role' => 'Nuovo ruolo', 'format' => 'Nuovo formato']])->assertOk();
    $this->putJson($url, ['reset_instruction_sections' => ['role']])->assertOk()
        ->assertJsonPath('data.sections.instructions.instruction_sections.role', $starting['role'])
        ->assertJsonPath('data.sections.instructions.instruction_sections.format', 'Nuovo formato');
    $this->putJson($url, ['reset_instruction_sections' => AiInstructionSections::KEYS])->assertOk()
        ->assertJsonPath('data.sections.instructions.instruction_sections', $starting);

    $this->putJson($url, ['instruction_sections' => ['made_up' => 'x']])->assertUnprocessable();
    $this->putJson($url, ['reset_instruction_sections' => ['made_up']])->assertUnprocessable();
    $this->putJson($url, ['instruction_sections' => ['role' => ['x']]])->assertUnprocessable();
});
