<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\AiService;
use App\Enums\AiSpendPeriod;
use App\Models\Concerns\LogsModelActivity;
use App\Observers\AiAssistantSettingObserver;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Single-row settings of the AI assistant (spec 0433). Audited through
 * LogsModelActivity (author and date of every change). It never holds the
 * key of any service (they live in AiServiceCredential). Read and written only through AiAssistantSettingsService.
 */
#[Fillable([
    'enabled', 'model_id',
    'routing_zdr', 'routing_data_collection', 'routing_require_parameters',
    'spend_cap_person_usd', 'spend_cap_total_usd', 'updated_by_id',
    'spend_period_total', 'spend_period_function', 'spend_period_person', 'spend_total_reset_at', 'spend_total_reset_by_id',
    'service', 'reasoning_effort', 'preferred_providers', 'floating_enabled', 'page_enabled',
])]
#[ObservedBy(AiAssistantSettingObserver::class)]
class AiAssistantSetting extends Model
{
    use LogsModelActivity;

    /**
     * @return array<string, mixed>
     */
    protected function casts(): array
    {
        return [
            'enabled' => 'boolean',
            'routing_zdr' => 'boolean',
            'routing_require_parameters' => 'boolean',
            'floating_enabled' => 'boolean',
            'page_enabled' => 'boolean',
            'spend_cap_person_usd' => 'decimal:2',
            'spend_cap_total_usd' => 'decimal:2',
            'spend_period_total' => AiSpendPeriod::class,
            'spend_period_function' => AiSpendPeriod::class,
            'spend_period_person' => AiSpendPeriod::class,
            'spend_total_reset_at' => 'datetime',
            'preferred_providers' => 'array',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function spendTotalResetBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'spend_total_reset_by_id');
    }

    /**
     * A row just created has no `service` loaded: the column default (OpenRouter) applies.
     */
    public function activeService(): AiService
    {
        return AiService::tryFrom((string) $this->service) ?? AiService::OpenRouter;
    }

    /**
     * The routing block in the OpenRouter `provider` parameter shape.
     *
     * @return array{zdr: bool, data_collection: string, require_parameters: bool}
     */
    public function routing(): array
    {
        return [
            'zdr' => $this->routing_zdr,
            'data_collection' => $this->routing_data_collection,
            'require_parameters' => $this->routing_require_parameters,
        ];
    }
}
