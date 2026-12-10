<?php

declare(strict_types=1);

namespace App\Services\AiAssistant\Anthropic;

use Illuminate\Container\Attributes\Config;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;

/**
 * Where and how Anthropic is called, shared by the adapter and the catalog: address, API version and the
 * headers. The key comes from the caller (`ApiKeySource`); this class never stores it. Redirects are never
 * followed because every request carries the key.
 */
final readonly class AnthropicConnection
{
    public const DEFAULT_BASE_URL = 'https://api.anthropic.com';

    public const DEFAULT_API_VERSION = '2026-10-21';

    public function __construct(
        #[Config('ai-assistant.anthropic.base_url')] private string $baseUrl = self::DEFAULT_BASE_URL,
        private string $apiVersion = self::DEFAULT_API_VERSION,
    ) {}

    public function url(string $path): string
    {
        return rtrim($this->baseUrl, '/').'/'.ltrim($path, '/');
    }

    public function request(string $key): PendingRequest
    {
        return Http::withHeaders(['x-api-key' => $key, 'anthropic-version' => $this->apiVersion])
            ->withoutRedirecting()
            ->acceptJson();
    }
}
