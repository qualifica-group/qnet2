<?php

declare(strict_types=1);

namespace App\Services\AiAssistant\Credentials;

use App\Enums\AiService;
use App\Models\AiServiceCredential;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use InvalidArgumentException;

/**
 * Saves and reports the key of each model service (spec 0456, ADR 0029). Write-only: `statuses()` shows
 * presence, the last four characters, the date and the author, never the key. A blank or missing field
 * keeps the saved key; a key is removed only when listed in `$remove`. It also holds the flag of a key
 * the service refused (never the key itself).
 */
class AiServiceCredentialService
{
    /**
     * @return array<string, array{present: bool, last_four: string|null, updated_at: string|null, updated_by: array{id: int, name: string}|null}>
     */
    public function statuses(): array
    {
        $saved = AiServiceCredential::query()->with('updatedBy:id,name')->get()->keyBy(fn (AiServiceCredential $c): string => $c->service->value);

        $statuses = [];
        foreach (AiService::cases() as $service) {
            $credential = $saved->get($service->value);
            $statuses[$service->value] = $credential === null
                ? ['present' => false, 'last_four' => null, 'updated_at' => null, 'updated_by' => null]
                : [
                    'present' => true,
                    'last_four' => $credential->lastFour(),
                    'updated_at' => $credential->updated_at?->toIso8601String(),
                    'updated_by' => $credential->updatedBy === null ? null : ['id' => $credential->updatedBy->id, 'name' => $credential->updatedBy->name],
                ];
        }

        return $statuses;
    }

    /**
     * @param  array<string, string|null>  $apiKeys  keys by service value
     * @param  list<string>  $remove  service values whose key is removed
     */
    public function apply(array $apiKeys, array $remove, ?User $actor): void
    {
        // Step 1: validate every service name before touching anything
        $keys = [];
        foreach ($apiKeys as $service => $key) {
            $keys[$this->service((string) $service)->value] = trim((string) $key);
        }
        $removed = array_map(fn (string $service): string => $this->service($service)->value, $remove);

        // Step 2: save the non-empty keys, then remove the explicit ones
        foreach (array_filter($keys, fn (string $key): bool => $key !== '') as $service => $key) {
            AiServiceCredential::query()->updateOrCreate(['service' => $service], ['api_key' => $key, 'updated_by_id' => $actor?->id]);
        }
        AiServiceCredential::query()->whereIn('service', $removed)->delete();

        // Step 3: a new or removed key is no longer the one the service refused
        foreach ([...array_keys(array_filter($keys, fn (string $key): bool => $key !== '')), ...$removed] as $service) {
            Cache::forget(self::rejectedKey($service));
        }
    }

    /** The service answered 401 or 403 to the saved key: the settings page shows it until the key changes. */
    public function markRejected(AiService $service): void
    {
        Cache::forever(self::rejectedKey($service->value), true);
    }

    public function isRejected(AiService $service): bool
    {
        return Cache::get(self::rejectedKey($service->value), false) === true;
    }

    private static function rejectedKey(string $service): string
    {
        return 'ai-assistant:key-rejected:'.$service;
    }

    private function service(string $value): AiService
    {
        return AiService::tryFrom($value) ?? throw new InvalidArgumentException('Unknown model service.');
    }
}
