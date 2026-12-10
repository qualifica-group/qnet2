<?php

declare(strict_types=1);

namespace App\Services\AiAssistant\Catalog;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

/**
 * The one way the assistant reads the JSON lists of OpenRouter (models, endpoints, usage): the address comes from the
 * configuration, the timeout is the catalog one, redirects are never followed because a request may carry the key.
 * The key is optional: the public lists need none.
 */
final class OpenRouterHttp
{
    /**
     * @param  array<string, string>  $query
     * @return array<string, mixed>|null the decoded body, or null when OpenRouter cannot be reached or does not answer 2xx with a JSON object
     */
    public static function get(string $path, array $query = [], ?string $key = null): ?array
    {
        $request = Http::acceptJson()->timeout((int) config('ai-assistant.settings.catalog_timeout_seconds'))->withoutRedirecting();

        try {
            $response = (filled($key) ? $request->withToken($key) : $request)->get(config('ai-assistant.openrouter.base_url').$path, $query);
        } catch (ConnectionException) {
            return null;
        }

        $body = $response->successful() ? $response->json() : null;

        return is_array($body) ? $body : null;
    }
}
