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
        $send = fn (?string $token) => Http::acceptJson()->timeout((int) config('ai-assistant.settings.catalog_timeout_seconds'))->withoutRedirecting()
            ->when(filled($token), fn ($request) => $request->withToken($token))
            ->get(config('ai-assistant.openrouter.base_url').$path, $query);

        try {
            $response = $send($key);
            // A refused key must not hide a public list: the call that uses the key fails with its own, exact code
            if (filled($key) && in_array($response->status(), [401, 403], true)) {
                $response = $send(null);
            }
        } catch (ConnectionException) {
            return null;
        }

        $body = $response->successful() ? $response->json() : null;

        return is_array($body) ? $body : null;
    }
}
