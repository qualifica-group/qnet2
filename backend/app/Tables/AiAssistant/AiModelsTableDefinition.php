<?php

declare(strict_types=1);

namespace App\Tables\AiAssistant;

/**
 * Columns of the models grid; the secondary ones start hidden, as in the grid.
 */
class AiModelsTableDefinition extends AiCatalogTableDefinition
{
    public function domain(): string
    {
        return 'ai-assistant-models';
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function columns(): array
    {
        return $this->columnsFrom(['family', 'name', 'released_at', 'context_length', 'max_output_tokens', 'price_input', 'price_output', 'price_cache_read', 'inputs', 'outputs', 'reasoning_levels', 'trend_rank', 'tool_usage_7d'], ['max_output_tokens', 'price_cache_read', 'reasoning_levels', 'trend_rank', 'tool_usage_7d']);
    }
}
