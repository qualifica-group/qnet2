<?php

use App\Enums\AiService;
use App\Services\AiAssistant\Agent\OpenRouterAgentClient;
use App\Services\AiAssistant\Catalog\ApiKeySource;
use App\Services\AiAssistant\Catalog\OpenRouterProviderList;
use App\Services\AiAssistant\Model\ModelRequest;
use App\Services\AiAssistant\Model\NeutralMessage;
use App\Services\AiAssistant\Model\ToolDefinition;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Factory;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

uses(RefreshDatabase::class);

// Seam: with `require_parameters` OpenRouter drops every provider that lacks a parameter the request carries (404 "No endpoints
// found that can handle the requested parameters"); the list of a position offers only providers that survive that filter.

function opp_list(): OpenRouterProviderList
{
    return new OpenRouterProviderList(new class implements ApiKeySource
    {
        public function keyFor(AiService $service): ?string
        {
            return 'sk-or-fake-parameters-key';
        }
    });
}

function opp_endpoint(string $tag, array $parameters): array
{
    return ['tag' => $tag, 'provider_name' => ucfirst($tag), 'supported_parameters' => $parameters, 'pricing' => ['prompt' => '0.000001', 'completion' => '0.000002']];
}

/** @return list<string> */
function opp_tags(bool $requireParameters, ?string $effort): array
{
    Http::fake(['*/models/acme/m/endpoints' => Http::response(['data' => ['endpoints' => [
        opp_endpoint('full', ['tools', 'parallel_tool_calls', 'max_tokens', 'reasoning']),
        opp_endpoint('no-reasoning', ['tools', 'parallel_tool_calls', 'max_tokens']),
        opp_endpoint('no-parallel', ['tools', 'max_tokens', 'reasoning']),
        opp_endpoint('no-max-tokens', ['tools', 'parallel_tool_calls', 'reasoning']),
    ]]])]);

    return array_map(fn ($p) => $p->tag, opp_list()->forModel('acme/m', false, 'allow', $requireParameters, $effort)->providers);
}

beforeEach(function () {
    Cache::flush();
    config(['ai-assistant.openrouter.base_url' => 'https://openrouter.test/api/v1']);
});

it('keeps only the providers that support every parameter the request sends, tools included, when parameters are required', function () {
    expect(opp_tags(true, null))->toBe(['full', 'no-reasoning']);
});

it('also requires reasoning when the position has a level', function () {});

it('asks only for tools when the parameters are not required', function () {
    expect(opp_tags(false, 'low'))->toBe(['full', 'no-reasoning', 'no-parallel', 'no-max-tokens']);
});

it('requires every parameter the agent really sends, so the list cannot drift from the request', function () {
    aiapi_configure(openLinks: false);
    Http::fake(['openrouter.test/*' => Http::response(aiapi_text_body())]);
    $tool = new ToolDefinition('search_operations', 'Search', ['type' => 'object', 'properties' => []]);

    app(OpenRouterAgentClient::class)->complete(new ModelRequest('vendor/model-y', '', [NeutralMessage::user('hi')], [$tool], 4096, 120, 10, reasoningEffort: 'low', sessionId: 's1'));

    $sent = Http::recorded()->map(fn (array $pair): Request => $pair[0])->first()->data();
    Http::swap(new Factory); // the stub of the first call would answer the endpoints too
    config(['ai-assistant.openrouter.base_url' => 'https://openrouter.test/api/v1']);
    $notParameters = ['model', 'stream', 'messages', 'provider', 'session_id'];
    Http::fake(['*/models/acme/m/endpoints' => Http::response(['data' => ['endpoints' => [
        opp_endpoint('only-sent', array_keys(array_diff_key($sent, array_flip($notParameters)))),
    ]]])]);

    expect(array_map(fn ($p) => $p->tag, opp_list()->forModel('acme/m', false, 'allow', true, 'low')->providers))->toBe(['only-sent']);
});
