<?php

declare(strict_types=1);

namespace App\Services\AiAssistant\SpendLimits;

use App\Enums\AiSpendPeriod;
use App\Models\AiAssistantSetting;
use App\Models\AiSpendLimit;
use App\Models\User;
use App\Services\AiAssistant\Settings\AiAssistantSettingsService;
use Illuminate\Support\Facades\DB;

/**
 * What the pages of the spend limits share (spec 0458): the reading of the period, the lock of the settings row
 * and who changed or reset a row last.
 */
class AiSpendLimitPageSupport
{
    public function __construct(private readonly AiAssistantSettingsService $settings) {}

    /**
     * The period of the subject, when it began and when it ends.
     *
     * @return array{period: string, period_started_at: string, next_reset_at: string}
     */
    public function reading(AiSpendPeriod $period): array
    {
        $now = now();

        return [
            'period' => $period->value,
            'period_started_at' => $period->startAt($now)->toIso8601String(),
            'next_reset_at' => $period->nextStartAt($now)->toIso8601String(),
        ];
    }

    /**
     * Runs the change on the settings row locked until commit, as every other save of the row.
     *
     * @param  callable(AiAssistantSetting): void  $change
     */
    public function lockedSetting(callable $change): void
    {
        DB::transaction(function () use ($change): void {
            $change(AiAssistantSetting::query()->lockForUpdate()->findOrFail($this->settings->current()->getKey()));
        });
    }

    /**
     * @return array{id: int, name: string}|null
     */
    public function author(?User $user): ?array
    {
        return $user === null ? null : ['id' => $user->id, 'name' => $user->name];
    }

    /**
     * @return array{reset_at: string|null, reset_by: array{id: int, name: string}|null, updated_at: string|null, updated_by: array{id: int, name: string}|null}
     */
    public function authorship(?AiSpendLimit $row): array
    {
        return [
            'reset_at' => $row?->reset_at?->toIso8601String(),
            'reset_by' => $this->author($row?->resetBy),
            'updated_at' => $row?->updated_at?->toIso8601String(),
            'updated_by' => $this->author($row?->updatedBy),
        ];
    }
}
