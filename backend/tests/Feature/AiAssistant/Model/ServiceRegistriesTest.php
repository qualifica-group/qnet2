<?php

declare(strict_types=1);

use App\Enums\AiService;
use App\Services\AiAssistant\Anthropic\AnthropicModelCatalog;
use App\Services\AiAssistant\Anthropic\AnthropicModelClient;
use App\Services\AiAssistant\Catalog\ModelCatalogs;
use App\Services\AiAssistant\Model\AiModelClients;
use App\Services\AiAssistant\OpenAi\OpenAiModelCatalog;
use App\Services\AiAssistant\OpenAi\OpenAiResponsesClient;

it('gives the adapter and the catalog of every service, each of its own service', function (AiService $service, string $client, string $catalog) {
    $clients = app(AiModelClients::class);
    $catalogs = app(ModelCatalogs::class);

    expect($clients->for($service))->toBeInstanceOf($client)
        ->and($clients->for($service)->service())->toBe($service)
        ->and($catalogs->for($service))->toBeInstanceOf($catalog)
        ->and($catalogs->for($service)->service())->toBe($service);
})->with([
    'anthropic' => [AiService::Anthropic, AnthropicModelClient::class, AnthropicModelCatalog::class],
    'openai' => [AiService::OpenAi, OpenAiResponsesClient::class, OpenAiModelCatalog::class],
]);

it('covers every service of the enum in both registries', function () {
    foreach (AiService::cases() as $service) {
        expect(app(AiModelClients::class)->for($service)->service())->toBe($service)
            ->and(app(ModelCatalogs::class)->for($service)->service())->toBe($service);
    }
});
