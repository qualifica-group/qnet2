<?php

declare(strict_types=1);

namespace App\Services\AiAssistant\Settings;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use InvalidArgumentException;

/**
 * Ceilings of the write policy as the connector states them (`GET /assistant/policy`, contract of
 * 10/12/2026). Read with the same authentication headers as the entry `/assistant/mcp`. The page shows
 * them next to each field; when they can not be read they are unknown with a fixed reason and the page
 * keeps working (the connector reduces any value above its ceilings anyway).
 */
final readonly class AiWriteCeilings
{
    public const string PATH = '/assistant/policy';

    public const string REASON_NOT_CONFIGURED = 'not_configured';

    public const string REASON_INSECURE = 'insecure';

    public const string REASON_REJECTED = 'rejected';

    public const string REASON_UNREACHABLE = 'unreachable';

    public const string REASON_MALFORMED = 'malformed';

    private const array LOOPBACK_HOSTS = ['127.0.0.1', '::1', 'localhost'];

    public function __construct(
        public ?AiWritePolicy $policy = null,
        public ?string $reason = null,
    ) {}

    public function known(): bool
    {
        return $this->policy !== null;
    }

    /**
     * @param  string  $credential  the link credential of the person, the same the entry receives
     */
    public function read(string $credential): self
    {
        // Step 1: the connector is configured and the secret does not travel in the clear
        $url = rtrim((string) config('ai-assistant.connector.url'), '/');
        $secret = (string) config('ai-assistant.connector.secret');
        if ($secret === '' || $url === '') {
            return new self(reason: self::REASON_NOT_CONFIGURED);
        }
        $parts = parse_url($url);
        if (($parts['scheme'] ?? '') === 'http' && ! in_array(trim((string) ($parts['host'] ?? ''), '[]'), self::LOOPBACK_HOSTS, true)) {
            return new self(reason: self::REASON_INSECURE);
        }

        // Step 2: one GET, no redirect (it would carry the secret elsewhere), the same headers as the entry
        try {
            $response = Http::withHeaders($this->headers($secret, $credential))
                ->withoutRedirecting()
                ->timeout((int) config('ai-assistant.connector.connect_timeout_seconds'))
                ->get($url.self::PATH);
        } catch (ConnectionException) {
            return $this->unknown(self::REASON_UNREACHABLE);
        }

        if ($response->status() === 401 || $response->status() === 403) {
            return $this->unknown(self::REASON_REJECTED);
        }
        if (! $response->successful()) {
            return $this->unknown(self::REASON_UNREACHABLE);
        }

        // Step 3: the object of the contract, every key, integers in range
        $ceilings = $response->json('tetti');
        try {
            return new self(policy: AiWritePolicy::fromArray(is_array($ceilings) ? $ceilings : []));
        } catch (InvalidArgumentException) {
            return $this->unknown(self::REASON_MALFORMED);
        }
    }

    /**
     * @return array<string, string>
     */
    private function headers(string $secret, string $credential): array
    {
        $headers = [
            'Accept' => 'application/json',
            'x-assistant-secret' => $secret,
            'x-assistant-link-credential' => $credential,
        ];
        if (filled(config('ai-assistant.connector.host'))) {
            $headers['Host'] = (string) config('ai-assistant.connector.host');
        }

        return $headers;
    }

    /** Sanitized log: the reason only, never the secret, the credential, the URL or a body. */
    private function unknown(string $reason): self
    {
        Log::warning('AI assistant write ceilings not readable', ['reason' => $reason]);

        return new self(reason: $reason);
    }
}
