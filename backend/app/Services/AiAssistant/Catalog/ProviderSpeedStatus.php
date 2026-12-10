<?php

declare(strict_types=1);

namespace App\Services\AiAssistant\Catalog;

/**
 * Whether the latency and tokens per second of a provider list can be trusted: OpenRouter gives them only to
 * callers with a key. The interface maps each case to a fixed text.
 */
enum ProviderSpeedStatus: string
{
    case Available = 'available';
    case NoKey = 'no_key';
    case Unavailable = 'unavailable';
}
