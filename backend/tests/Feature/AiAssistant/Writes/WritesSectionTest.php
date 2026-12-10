<?php

use App\Models\AiWritePolicySetting;
use App\Services\AiAssistant\Settings\AiWritePolicy;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Laravel\Sanctum\Sanctum;

uses(RefreshDatabase::class);

beforeEach(function () {
    aiapi_configure();
});

/** A request from the SPA of a super-admin: a real session token, the one the link of the assistant is opened from. */
function writes_as_admin(): void
{
    app('auth')->forgetGuards();
    test()->withHeader('Authorization', 'Bearer '.aiapi_super_admin()->createToken('web')->plainTextToken);
}

function writes_fake_ceilings(AiWritePolicy $ceilings): void
{
    Http::fake([AIAPI_CONNECTOR_URL.'/assistant/policy' => Http::response(['tetti' => $ceilings->toArray()])]);
}

function writes_body(array $changes = []): array
{
    return [...(new AiWritePolicy)->toArray(), ...$changes];
}

it('GET settings reads the saved policy and the ceilings of the connector with the credential of the link', function () {
    writes_fake_ceilings(new AiWritePolicy(maxGroup: 40));
    writes_as_admin();

    $writes = $this->getJson('/api/ai-assistant/settings')->assertOk()->json('data.sections.writes');

    expect($writes['policy'])->toBe((new AiWritePolicy)->toArray())
        ->and($writes['ceilings']['gruppo_massimo'])->toBe(40)
        ->and($writes['ceilings_reason'])->toBeNull();
    Http::assertSent(fn (Request $request): bool => $request->url() === AIAPI_CONNECTOR_URL.'/assistant/policy'
        && $request->header('x-assistant-secret') === [AIAPI_CONNECTOR_SECRET]
        && preg_match('/^[0-9a-f]{64}$/', $request->header('x-assistant-link-credential')[0] ?? '') === 1);
});

it('GET settings keeps working when the ceilings can not be read, with a fixed reason', function () {
    Http::fake([AIAPI_CONNECTOR_URL.'/assistant/policy' => Http::response('no', 500)]);
    writes_as_admin();

    $this->getJson('/api/ai-assistant/settings')->assertOk()
        ->assertJsonPath('data.sections.writes.ceilings', null)
        ->assertJsonPath('data.sections.writes.ceilings_reason', 'unreachable');
});

it('has no ceilings, and asks the connector nothing, when the request has no session token', function () {
    Http::fake();
    Sanctum::actingAs(aiapi_super_admin());

    $this->getJson('/api/ai-assistant/settings')->assertOk()
        ->assertJsonPath('data.sections.writes.ceilings', null)
        ->assertJsonPath('data.sections.writes.ceilings_reason', 'rejected');
    Http::assertNothingSent();
});

it('saves a policy under the ceilings and answers it', function () {
    writes_fake_ceilings(new AiWritePolicy);
    writes_as_admin();
    $body = writes_body(['gruppo_massimo' => 20, 'soglia' => ['creazione' => 5, 'modifica' => 5, 'eliminazione' => 0]]);

    $this->putJson('/api/ai-assistant/settings/writes', $body)->assertOk()
        ->assertJsonPath('data.sections.writes.policy', $body);

    expect(AiWritePolicySetting::query()->first()->toPolicy()->toArray())->toBe($body);
});

it('refuses a value above a ceiling with the fixed reason and saves nothing', function () {
    writes_fake_ceilings(new AiWritePolicy);
    writes_as_admin();

    $response = $this->putJson('/api/ai-assistant/settings/writes', writes_body(['gruppo_massimo' => 51]))->assertUnprocessable();

    expect($response->json('errors'))->toHaveKey('above_ceiling')
        ->and(AiWritePolicySetting::query()->count())->toBe(0);
});

it('refuses a malformed policy with the fixed reason and saves nothing', function (array $body) {
    writes_fake_ceilings(new AiWritePolicy);
    writes_as_admin();

    $response = $this->putJson('/api/ai-assistant/settings/writes', $body)->assertUnprocessable();

    expect($response->json('errors'))->toHaveKey('invalid')
        ->and(AiWritePolicySetting::query()->count())->toBe(0);
})->with([
    'window out of range' => fn () => writes_body(['finestra_ms' => 5]),
    'key missing' => fn () => array_diff_key(writes_body(), ['limite_ora' => 1]),
    'not an integer' => fn () => writes_body(['gruppo_massimo' => '20']),
    'extra class' => fn () => writes_body(['soglia' => ['creazione' => 1, 'modifica' => 1, 'eliminazione' => 1, 'x' => 1]]),
]);

it('saves a policy when the ceilings are unknown: the connector reduces it', function () {
    Http::fake([AIAPI_CONNECTOR_URL.'/assistant/policy' => Http::response('', 503)]);
    writes_as_admin();

    $this->putJson('/api/ai-assistant/settings/writes', writes_body(['gruppo_massimo' => 500]))->assertOk();

    expect(AiWritePolicySetting::query()->first()->max_group)->toBe(500);
});
