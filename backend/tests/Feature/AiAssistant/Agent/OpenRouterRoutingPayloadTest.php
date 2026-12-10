<?php

use App\Services\AiAssistant\Agent\OpenRouterAgentClient;
use App\Services\AiAssistant\Model\ModelRequest;
use App\Services\AiAssistant\Model\NeutralMessage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

uses(RefreshDatabase::class);

// Seam: the `provider` block that OpenRouterAgentClient sends, observed on the request that leaves (spec 0456, "Fornitori del modello").

const OR_ROUTING = ['zdr' => true, 'data_collection' => 'deny', 'require_parameters' => true, 'sort' => 'price'];
const OR_MAX_PRICE = ['prompt' => '1000', 'completion' => '2000', 'request' => '0'];

/** The `provider` block of the one request the client sent. */
function or_sent_provider(ModelRequest $request): array
{
    aiapi_configure(openLinks: false);
    Http::fake(['openrouter.test/*' => Http::response(aiapi_text_body())]);

    app(OpenRouterAgentClient::class)->complete($request);

    $sent = Http::recorded()->map(fn (array $pair): Request => $pair[0])->first();

    return $sent->data()['provider'];
}

/** @param list<string> $preferred */
function or_provider_request(array $preferred): ModelRequest
{
    return new ModelRequest('vendor/model-y', '', [NeutralMessage::user('hi')], [], 4096, 120, 10, preferredProviders: $preferred, routing: OR_ROUTING + ['max_price' => OR_MAX_PRICE]);
}

it('sends the fastest provider first when no preference is set, keeping the criteria and the max price', function () {
    expect(or_sent_provider(or_provider_request([])))->toBe([
        'zdr' => true, 'data_collection' => 'deny', 'require_parameters' => true,
        'sort' => 'throughput', 'max_price' => OR_MAX_PRICE,
    ]);
});

it('sends the preferred providers in order with the others allowed to take over, keeping the criteria and the max price', function () {
    expect(or_sent_provider(or_provider_request(['deepinfra', 'novita/fp8'])))->toBe([
        'zdr' => true, 'data_collection' => 'deny', 'require_parameters' => true,
        'order' => ['deepinfra', 'novita/fp8'], 'allow_fallbacks' => true, 'max_price' => OR_MAX_PRICE,
    ]);
});
