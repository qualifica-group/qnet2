<?php

declare(strict_types=1);

namespace App\Services\AiAssistant\Catalog;

use App\Enums\AiService;

/**
 * The catalog of one service (spec 0456): OpenRouter, Anthropic and OpenAI each implement it. The whole
 * list, no pagination, cached for the time set in "Avanzate" (`settings.models_cache_seconds`).
 * Only models the assistant can use are listed: they call tools and give text out.
 */
interface ModelCatalog
{
    public function service(): AiService;

    /**
     * @return list<ModelDescriptor>
     *
     * @throws ModelCatalogUnavailableException when the service cannot be reached or refuses the key
     */
    public function models(): array;

    /**
     * @throws ModelCatalogUnavailableException
     */
    public function find(string $modelId): ?ModelDescriptor;
}
