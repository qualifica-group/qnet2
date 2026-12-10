<?php

declare(strict_types=1);

namespace App\Tables\AiAssistant;

/**
 * Columns of the providers grid of the main model.
 */
class AiProvidersTableDefinition extends AiCatalogTableDefinition
{
    public function domain(): string
    {
        return 'ai-assistant-providers';
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function columns(): array
    {
        return $this->columnsFrom(['name', 'latency', 'throughput', 'uptime', 'quantization', 'input', 'output', 'cacheRead']);
    }
}
