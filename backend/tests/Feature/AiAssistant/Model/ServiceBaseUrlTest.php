<?php

use App\Enums\AiService;
use App\Models\AiServiceCredential;
use App\Services\AiAssistant\Anthropic\AnthropicModelCatalog;
use App\Services\AiAssistant\Model\AiModelClients;
use App\Services\AiAssistant\Model\ModelRequest;
use App\Services\AiAssistant\Model\NeutralMessage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

require_once __DIR__.'/../Anthropic/AnthropicTestHelpers.php';

uses(RefreshDatabase::class);

// Spec 0456: the address of Anthropic and OpenAI is infrastructure (a proxy), read from the configuration.

beforeEach(function () {
    Cache::flush();
    AiServiceCredential::query()->create(['service' => 'anthropic', 'api_key' => ANTHROPIC_TEST_KEY]);
    AiServiceCredential::query()->create(['service' => 'openai', 'api_key' => 'sk-fake-openai-key-4242']);
});

it('lists the Anthropic models from the configured base address', function () {
    config()->set('ai-assistant.anthropic.base_url', 'https://anthropic-proxy.test');
    Http::fake(['anthropic-proxy.test/v1/models*' => Http::response(['data' => [], 'has_more' => false])]);

    app(AnthropicModelCatalog::class)->models();

    Http::assertSent(fn ($request) => str_starts_with($request->url(), 'https://anthropic-proxy.test/v1/models'));
});

it('calls the OpenAI responses endpoint of the configured base address', function () {
    config()->set('ai-assistant.openai.base_url', 'https://openai-proxy.test/v1');
    Http::fake(['openai-proxy.test/*' => Http::response('', 500)]);

    try {
        app(AiModelClients::class)->for(AiService::OpenAi)->complete(new ModelRequest('gpt-6.1-terra', '', [NeutralMessage::user('hi')], [], 100, 30, 5));
    } catch (Throwable) {
    }

    Http::assertSent(fn ($request) => $request->url() === 'https://openai-proxy.test/v1/responses');
});

it('calls the Anthropic messages endpoint of the configured base address', function () {
    config()->set('ai-assistant.anthropic.base_url', 'https://anthropic-proxy.test');
    Http::fake(['anthropic-proxy.test/*' => Http::response('', 500)]);

    try {
        app(AiModelClients::class)->for(AiService::Anthropic)->complete(new ModelRequest('claude-opus-5-5', '', [NeutralMessage::user('hi')], [], 100, 30, 5));
    } catch (Throwable) {
    }

    Http::assertSent(fn ($request) => $request->url() === 'https://anthropic-proxy.test/v1/messages');
});
