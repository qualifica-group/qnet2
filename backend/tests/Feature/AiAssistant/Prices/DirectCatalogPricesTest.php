<?php

use App\Enums\AiService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;

require_once __DIR__.'/../Anthropic/AnthropicTestHelpers.php';

uses(RefreshDatabase::class);

// Ticket 04: the catalogs of the direct services carry the OpenRouter price of each model, or no price.

it('lists an Anthropic model with the OpenRouter price and one OpenRouter does not list without a price', function () {
    Cache::flush();
    config()->set('ai-assistant.anthropic.base_url', 'https://anthropic.test');
    anthropic_fake([]);
    aiapi_price_direct_model(AiService::Anthropic, 'claude-opus-5-5', '5', '25');
    $catalog = anthropic_catalog();

    expect($catalog->find('claude-opus-5-5')->prices->toArray())->toMatchArray(['input' => '5', 'output' => '25'])
        ->and($catalog->find('claude-haiku-4-5')->prices->input)->toBeNull()
        ->and($catalog->find('claude-haiku-4-5')->prices->output)->toBeNull();
});
