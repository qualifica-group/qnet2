<?php

declare(strict_types=1);

namespace App\Services\AiAssistant\Catalog;

use App\Enums\AiService;
use App\Services\AiAssistant\Credentials\DatabaseApiKeySource;
use Illuminate\Container\Attributes\Bind;

/**
 * Where the key of a service is read from (spec 0456, ADR 0029): the saved credential. Adapters and
 * catalogs ask this and never read `config()` or the database themselves, so the source can change
 * without touching them.
 */
#[Bind(DatabaseApiKeySource::class)]
interface ApiKeySource
{
    /**
     * The key in clear, or null when none is saved. Never logged, never returned by an API.
     */
    public function keyFor(AiService $service): ?string;
}
