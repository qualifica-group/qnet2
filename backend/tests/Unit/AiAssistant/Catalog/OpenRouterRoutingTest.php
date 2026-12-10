<?php

use App\Services\AiAssistant\Catalog\OpenRouterRouting;

const ROUTING_CRITERIA = ['zdr' => true, 'data_collection' => 'deny', 'require_parameters' => true, 'sort' => 'throughput'];
const ROUTING_MAX_PRICE = ['prompt' => '0.5', 'completion' => '2.0'];

it('sorts by throughput when no provider is preferred, keeping the criteria and the max price', function () {
    expect((new OpenRouterRouting)->provider(ROUTING_CRITERIA, [], ROUTING_MAX_PRICE))->toBe([
        'zdr' => true,
        'data_collection' => 'deny',
        'require_parameters' => true,
        'sort' => 'throughput',
        'max_price' => ROUTING_MAX_PRICE,
    ]);
});

it('orders the preferred providers as given and lets the others take over', function () {
    $provider = (new OpenRouterRouting)->provider(ROUTING_CRITERIA, ['fast-inc', 'slow-inc'], ROUTING_MAX_PRICE);

    expect($provider)->toBe([
        'zdr' => true,
        'data_collection' => 'deny',
        'require_parameters' => true,
        'order' => ['fast-inc', 'slow-inc'],
        'allow_fallbacks' => true,
        'max_price' => ROUTING_MAX_PRICE,
    ])->not->toHaveKey('sort');
});

it('treats an empty preference as the fastest at the moment', function () {
    expect((new OpenRouterRouting)->provider(ROUTING_CRITERIA, [], null))->toHaveKey('sort', 'throughput')->not->toHaveKey('order');
});

it('drops keys outside the criteria and omits an empty max price', function () {
    $provider = (new OpenRouterRouting)->provider(ROUTING_CRITERIA + ['order' => ['x'], 'only' => ['y']], [], null);

    expect($provider)->not->toHaveKeys(['order', 'only', 'max_price']);
});
