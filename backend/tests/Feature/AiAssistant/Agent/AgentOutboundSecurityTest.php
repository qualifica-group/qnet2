<?php

use App\Services\AiAssistant\Agent\ConnectorClient;
use App\Services\AiAssistant\Agent\ConnectorUnavailableException;
use App\Services\AiAssistant\Agent\OpenRouterAgentClient;
use App\Services\AiAssistant\Model\ModelCallException;
use App\Services\AiAssistant\Model\ModelFailureKind;
use App\Services\AiAssistant\Model\ModelRequest;
use App\Services\AiAssistant\Model\NeutralMessage;
use App\Services\AiAssistant\Settings\AiWritePolicy;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

// The key of the model service is read from the saved credential (ticket 05), so the database is needed.
uses(RefreshDatabase::class);

beforeEach(function () {
    aiapi_configure(openLinks: false);
    Cache::flush();
});

// Rete in uscita (security.md): a 3xx is never followed, so the secret and the credential never reach another address.
it('does not follow a redirect of the connector and closes the call with the fixed error', function () {
    $options = [];
    Http::fake(['connector.test/*' => function ($request, array $requestOptions) use (&$options) {
        $options[] = $requestOptions['allow_redirects'] ?? null;

        return Http::response('', 302, ['Location' => 'http://evil.test/steal']);
    }]);

    expect(fn () => app(ConnectorClient::class)->tools('credential', new AiWritePolicy))->toThrow(ConnectorUnavailableException::class)
        ->and($options)->toBe([false]);
});

it('does not follow a redirect of OpenRouter and closes the call as an outage', function () {
    $options = [];
    Http::fake(['openrouter.test/*' => function ($request, array $requestOptions) use (&$options) {
        $options[] = $requestOptions['allow_redirects'] ?? null;

        return Http::response('', 307, ['Location' => 'http://evil.test/steal']);
    }]);
    try {
        app(OpenRouterAgentClient::class)->complete(new ModelRequest('vendor/model-y', '', [NeutralMessage::user('hi')], [], 4096, 120, 10));
        $this->fail('expected an exception');
    } catch (ModelCallException $exception) {
        expect($exception->kind)->toBe(ModelFailureKind::Outage)->and($options)->toBe([false]);
    }
});

it('refuses to send the secret and the credential over plain http to a host that is not loopback', function (string $url) {
    Log::spy();
    Http::fake();
    config()->set('ai-assistant.connector.url', $url);

    expect(fn () => app(ConnectorClient::class)->tools('credential', new AiWritePolicy))->toThrow(ConnectorUnavailableException::class);

    Http::assertNothingSent();
    Log::shouldHaveReceived('warning')->withArgs(fn (string $message, array $context = []): bool => ($context['reason'] ?? null) === 'insecure_url'
        && ! str_contains(json_encode($context), 'example.com'));
})->with(['http://connector.example.com:3000', 'http://10.0.0.5:3000', 'http://127.0.0.1.evil.test', 'HTTP://connector.example.com:3000']);

it('applies the same rules to the confirmation route: no redirect, no plain http outside loopback', function () {
    $options = [];
    Http::fake(['connector.test/*' => function ($request, array $requestOptions) use (&$options) {
        $options[] = $requestOptions['allow_redirects'] ?? null;

        return Http::response('', 302, ['Location' => 'http://evil.test/steal']);
    }]);

    expect(fn () => app(ConnectorClient::class)->confirm('credential', new AiWritePolicy, 'preview-1'))->toThrow(ConnectorUnavailableException::class)
        ->and($options)->toBe([false]);

    config()->set('ai-assistant.connector.url', 'http://connector.example.com:3000');

    expect(fn () => app(ConnectorClient::class)->confirm('credential', new AiWritePolicy, 'preview-1'))->toThrow(ConnectorUnavailableException::class)
        ->and($options)->toHaveCount(1);
});

it('sends to loopback over http and to any host over https', function (string $url) {
    Http::fake(['*' => Http::response(aiapi_connector_tools(), 200, ['Content-Type' => 'text/event-stream'])]);
    config()->set('ai-assistant.connector.url', $url);

    expect(app(ConnectorClient::class)->tools('credential', new AiWritePolicy))->not->toBe([]);
})->with(['http://127.0.0.1:3000', 'http://localhost:3000', 'http://[::1]:3000', 'https://connector.example.com']);
