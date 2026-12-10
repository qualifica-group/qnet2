<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\AiService;
use App\Models\Concerns\LogsModelActivity;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * The key of one model service, one row per service (spec 0456, ADR 0029). Encrypted at rest and hidden
 * from serialization; LogsModelActivity excludes every hidden attribute, so the key never reaches the
 * activity log (a change of the key alone leaves no entry: `updated_by_id` and `updated_at` say who and when).
 * The API shows only whether a key is present and its last four characters.
 */
#[Fillable(['service', 'api_key', 'updated_by_id'])]
#[Hidden(['api_key'])]
class AiServiceCredential extends Model
{
    use LogsModelActivity;

    /** A shorter key would come back whole in `last_four`. */
    public const int MIN_KEY_LENGTH = 8;

    public const int MAX_KEY_LENGTH = 512;

    /**
     * @return array<string, mixed>
     */
    protected function casts(): array
    {
        return ['api_key' => 'encrypted', 'service' => AiService::class];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by_id');
    }

    public function lastFour(): string
    {
        return mb_substr((string) $this->api_key, -4);
    }
}
