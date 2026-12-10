<?php

declare(strict_types=1);

namespace App\Services\AiAssistant\Credentials;

use App\Enums\AiService;
use App\Models\AiServiceCredential;
use App\Services\AiAssistant\Catalog\ApiKeySource;

/**
 * Reads the key of a service from the saved credential (spec 0456, ADR 0029); the `.env` no longer holds it.
 */
final class DatabaseApiKeySource implements ApiKeySource
{
    public function keyFor(AiService $service): ?string
    {
        $key = AiServiceCredential::query()->where('service', $service->value)->value('api_key');

        return is_string($key) && $key !== '' ? $key : null;
    }
}
