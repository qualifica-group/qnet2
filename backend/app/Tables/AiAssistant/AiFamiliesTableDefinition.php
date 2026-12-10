<?php

declare(strict_types=1);

namespace App\Tables\AiAssistant;

/**
 * Columns of the families grid (first level of the OpenRouter view).
 */
class AiFamiliesTableDefinition extends AiCatalogTableDefinition
{
    public function domain(): string
    {
        return 'ai-assistant-families';
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function columns(): array
    {
        return $this->columnsFrom(['name', 'model_count', 'latest_release_at']);
    }
}
