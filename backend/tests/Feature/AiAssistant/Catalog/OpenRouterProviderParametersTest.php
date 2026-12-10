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
        opp_endpoint('full', ['tools', 'reasoning']),
        opp_endpoint('no-reasoning', ['tools']),
        opp_endpoint('no-tools', ['reasoning']),
    ]]])]);

    return array_map(fn ($p) => $p->tag, opp_list()->forModel('acme/m', false, 'allow', $requireParameters, $effort)->providers);
}

beforeEach(function () {
    Cache::flush();
    config(['ai-assistant.openrouter.base_url' => 'https://openrouter.test/api/v1']);
});

it('keeps the providers with tools, and asks nothing else without a level, when parameters are required', function () {
    expect(opp_tags(true, null))->toBe(['full', 'no-reasoning']);
});

it('also requires reasoning when the position has a level', function () {
    expect(opp_tags(true, 'low'))->toBe(['full']);
});

it('asks only for tools when the parameters are not required, whatever the level', function () {
    expect(opp_tags(false, 'low'))->toBe(['full', 'no-reasoning']);
});

it('asks of the providers every parameter the agent sends that they must declare, so the list cannot drift from the request', function () {
    aiapi_configure(openLinks: false);
    Http::fake(['openrouter.test/*' => Http::response(aiapi_text_body())]);
    $tool = new ToolDefinition('search_operations', 'Search', ['type' => 'object', 'properties' => []]);

    app(OpenRouterAgentClient::class)->complete(new ModelRequest('vendor/model-y', '', [NeutralMessage::user('hi')], [$tool], 4096, 120, 10, reasoningEffort: 'low', sessionId: 's1'));

    // Not parameters of the model, or accepted by every provider (`max_tokens`, Azure maps it); a new key must be weighed here
    $notFiltered = ['model', 'stream', 'messages', 'provider', 'session_id', 'max_tokens'];
    $sent = array_keys(Http::recorded()->map(fn (array $pair): Request => $pair[0])->first()->data());

    expect(array_values(array_diff($sent, $notFiltered)))->toEqualCanonicalizing(['tools', 'reasoning']);

    Http::swap(new Factory); // the stub of the call above would answer the endpoints too
    config(['ai-assistant.openrouter.base_url' => 'https://openrouter.test/api/v1']);
    expect(opp_tags(true, 'low'))->toBe(['full']);
});
