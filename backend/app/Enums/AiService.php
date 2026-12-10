<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * The service the assistant calls the model through (spec 0456, ADR 0029): one is active at a time,
 * each keeps its own key and its own catalog.
 */
enum AiService: string
{
    case OpenRouter = 'openrouter';
    case Anthropic = 'anthropic';
    case OpenAi = 'openai';

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_map(fn (self $service): string => $service->value, self::cases());
    }
}
