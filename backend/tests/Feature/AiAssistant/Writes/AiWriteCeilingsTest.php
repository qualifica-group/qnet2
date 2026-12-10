<?php

use App\Services\AiAssistant\Settings\AiWriteCeilings;
use App\Services\AiAssistant\Settings\AiWritePolicy;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

const CEILINGS_SECRET = 'fake-connector-secret-for-tests';
const CEILINGS_CREDENTIAL = 'fake-link-credential-for-tests';

beforeEach(function () {
    config([
        'ai-assistant.connector.url' => 'http://127.0.0.1:3000',
        'ai-assistant.connector.host' => 'connector.example.test',
        'ai-assistant.connector.secret' => CEILINGS_SECRET,
    ]);
});

it('reads the ceilings from the connector with the authentication headers of the entry', function () {
    Http::fake(['*' => Http::response(['tetti' => (new AiWritePolicy(maxGroup: 20))->toArray()])]);

    $ceilings = app(AiWriteCeilings::class)->read(CEILINGS_CREDENTIAL);

    expect($ceilings->known())->toBeTrue()
        ->and($ceilings->policy->maxGroup)->toBe(20)
        ->and($ceilings->reason)->toBeNull();
    Http::assertSent(fn (Request $request) => $request->method() === 'GET'
        && $request->url() === 'http://127.0.0.1:3000/assistant/policy'
        && $request->header('x-assistant-secret') === [CEILINGS_SECRET]
        && $request->header('x-assistant-link-credential') === [CEILINGS_CREDENTIAL]
        && $request->header('Host') === ['connector.example.test']);
});

it('gives unknown ceilings with a fixed reason when the connector answers badly', function (mixed $fake, string $reason) {
    Http::fake(['*' => $fake]);

    $ceilings = app(AiWriteCeilings::class)->read(CEILINGS_CREDENTIAL);

    expect($ceilings->known())->toBeFalse()
        ->and($ceilings->policy)->toBeNull()
        ->and($ceilings->reason)->toBe($reason);
})->with([
    'refused' => [fn () => Http::response('no', 401), 'rejected'],
    'server error' => [fn () => Http::response('no', 500), 'unreachable'],
    'not JSON' => [fn () => Http::response('<html>'), 'malformed'],
    'missing key' => [fn () => Http::response(['tetti' => ['finestra_ms' => 300000]]), 'malformed'],
    'value out of range' => [fn () => Http::response(['tetti' => [...(new AiWritePolicy)->toArray(), 'finestra_ms' => 5]]), 'malformed'],
    'no tetti key' => [fn () => Http::response(['altro' => 1]), 'malformed'],
]);

it('gives unreachable when the connection fails, without throwing and without logging secrets', function () {
    Http::fake(['*' => Http::failedConnection()]);
    Log::spy();

    $ceilings = app(AiWriteCeilings::class)->read(CEILINGS_CREDENTIAL);

    expect($ceilings->known())->toBeFalse()->and($ceilings->reason)->toBe('unreachable');
    Log::shouldHaveReceived('warning')->withArgs(fn (string $message, array $context = []) => ! str_contains(json_encode($context), CEILINGS_SECRET)
        && ! str_contains(json_encode($context), CEILINGS_CREDENTIAL));
});

it('does not call the connector when it is not configured or the transport is insecure', function (array $config, string $reason) {
    config($config);
    Http::fake();

    expect(app(AiWriteCeilings::class)->read(CEILINGS_CREDENTIAL)->reason)->toBe($reason);
    Http::assertNothingSent();
})->with([
    'no secret' => [['ai-assistant.connector.secret' => null], 'not_configured'],
    'plain http off loopback' => [['ai-assistant.connector.url' => 'http://203.0.113.5:3000'], 'insecure'],
]);
