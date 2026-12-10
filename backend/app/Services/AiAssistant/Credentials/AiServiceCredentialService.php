<?php

declare(strict_types=1);

namespace App\Services\AiAssistant\Credentials;

use App\Enums\AiService;
use App\Models\AiServiceCredential;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Saves and reports the key of each model service (spec 0456, ADR 0029). Write-only: `statuses()` shows
 * presence, the last four characters, the date and the author, never the key. A blank or missing field
 * keeps the saved key; a key is removed only when listed in `$remove`. It also holds the flag of a key
 * the service refused (never the key itself).
 */
class AiServiceCredentialService
{
    public const string EVENT_CHANGED = 'key_changed';

    public const string EVENT_REMOVED = 'key_removed';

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
        // One row of the activity log for each key changed or removed: the service and the action, never a value
        // One transaction: a key never changes without its row in the activity log, nor half of the keys
        DB::transaction(function () use ($keys, $removed, $actor): void {
            foreach (array_filter($keys, fn (string $key): bool => $key !== '') as $service => $key) {
                activity()->withoutLogs(fn () => AiServiceCredential::query()->updateOrCreate(['service' => $service], ['api_key' => $key, 'updated_by_id' => $actor?->id]));
                $this->record($actor, self::EVENT_CHANGED, $service);
            }
            foreach ($removed as $service) {
                if (AiServiceCredential::query()->where('service', $service)->delete() > 0) {
                    $this->record($actor, self::EVENT_REMOVED, $service);
                }
            }
        });

        // Step 3: a new or removed key is no longer the one the service refused; after the commit of the outermost
        // transaction, so a rollback of a later step leaves the flag with the key that comes back
        $changed = [...array_keys(array_filter($keys, fn (string $key): bool => $key !== '')), ...$removed];
        DB::afterCommit(function () use ($changed): void {
            foreach ($changed as $service) {
                Cache::forget(self::rejectedKey($service));
            }
        });
    }

    /** A fingerprint of the saved key (never the key): a rejection counts only for the key it was answered to. */
    public function fingerprint(AiService $service): ?string
    {
        $key = AiServiceCredential::query()->where('service', $service->value)->first()?->api_key;

        return blank($key) ? null : hash_hmac('sha256', (string) $key, (string) config('app.key'));
    }

    /**
     * The service answered 401 or 403: the settings page shows it until the key changes. `$usedFingerprint` is
     * that of the key the call used; a late answer to a key replaced meanwhile does not flag the new one.
     */
    public function markRejected(AiService $service, ?string $usedFingerprint): void
    {
        if ($usedFingerprint !== null && $usedFingerprint === $this->fingerprint($service)) {
            Cache::forever(self::rejectedKey($service->value), $usedFingerprint);
        }
    }

    /** The flag holds the fingerprint of the refused key: a different key, or none, is not refused. */
    public function isRejected(AiService $service): bool
    {
        $refused = Cache::get(self::rejectedKey($service->value));

        return $refused !== null && $refused === $this->fingerprint($service);
    }

    private function record(?User $actor, string $event, string $service): void
    {
        activity()->causedBy($actor)->event($event)->useLog((new AiServiceCredential)->getTable())
            ->withProperties(['service' => $service])->log($event);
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
