<?php

declare(strict_types=1);

namespace App\Services\AiAssistant\Catalog;

use App\Enums\AiService;
use App\Models\AiAssistantSetting;
use App\Services\AiAssistant\Anthropic\AnthropicModelCatalog;
use App\Services\AiAssistant\OpenAi\OpenAiModelCatalog;
use App\Services\AiAssistant\Settings\OpenRouterCatalog;
use Illuminate\Contracts\Container\Container;

/**
 * The catalog of the service in force on the settings row and the main model in it: what the sections that
 * depend on the main model (reserves, reasoning level) check their values against.
 */
final class ActiveServiceCatalog
{
    /** @var array<string, class-string<ModelCatalog>> */
    private const array CATALOGS = [
        'openrouter' => OpenRouterCatalog::class,
        'anthropic' => AnthropicModelCatalog::class,
        'openai' => OpenAiModelCatalog::class,
    ];

    public function __construct(private readonly Container $container) {}

    /**
     * @return list<ModelDescriptor>
     *
     * @throws ModelCatalogUnavailableException
     */
    public function models(AiAssistantSetting $row): array
    {
        return $this->container->make(self::CATALOGS[$row->service ?? AiService::OpenRouter->value])->models();
    }

    /**
     * @param  list<ModelDescriptor>  $models  the models of the service, from `models()`
     */
    public function main(AiAssistantSetting $row, array $models): ?ModelDescriptor
    {
        foreach ($models as $model) {
            if ($model->id === $row->model_id) {
                return $model;
            }
        }

        return null;
    }
}
