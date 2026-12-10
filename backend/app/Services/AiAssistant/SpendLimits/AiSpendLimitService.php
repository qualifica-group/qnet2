<?php

declare(strict_types=1);

namespace App\Services\AiAssistant\SpendLimits;

use App\Models\AiAssistantSetting;
use App\Models\User;
use App\Services\AiAssistant\Costs\AiSpendMeter;
use App\Services\AiAssistant\Costs\AiSpendSubject;
use App\Services\AiAssistant\Settings\AiAssistantSettingsService;
use Illuminate\Support\Facades\DB;

/**
 * The pages of the spend limits (spec 0458): reads, saves and resets for each subject, one group of methods
 * each (company here). The measure is the one of `AiSpendMeter`; changes reach the activity log through the
 * models, with the values before and after.
 */
class AiSpendLimitService
{
    public function __construct(private readonly AiAssistantSettingsService $settings, private readonly AiSpendMeter $meter) {}

    /**
     * @return array<string, mixed>
     */
    public function company(): array
    {
        $setting = $this->settings->current()->load('spendTotalResetBy');
        $subject = AiSpendSubject::company();

        return $this->reading($subject, $setting) + [
            'amount_usd' => $setting->spend_cap_total_usd,
            'spent_usd' => $this->meter->spent($subject, $setting, now()),
            'reset_at' => $setting->spend_total_reset_at?->toIso8601String(),
            'reset_by' => $this->person($setting->spendTotalResetBy),
        ];
    }

    /**
     * @param  array{period: string, amount_usd: string|null}  $values
     * @return array<string, mixed>
     */
    public function saveCompany(array $values, User $actor): array
    {
        $this->lockedSetting(function (AiAssistantSetting $row) use ($values, $actor): void {
            $row->fill(['spend_period_total' => $values['period'], 'spend_cap_total_usd' => $values['amount_usd']]);
            $row->updated_by_id = $actor->id;
            $row->save();
        });

        return $this->company();
    }

    /**
     * @return array<string, mixed>
     */
    public function resetCompany(User $actor): array
    {
        $this->lockedSetting(function (AiAssistantSetting $row) use ($actor): void {
            $row->fill(['spend_total_reset_at' => now(), 'spend_total_reset_by_id' => $actor->id]);
            $row->save();
        });

        return $this->company();
    }

    /**
     * What the three readings share: the period of the subject, when it began and when it ends.
     *
     * @return array{period: string, period_started_at: string, next_reset_at: string}
     */
    private function reading(AiSpendSubject $subject, AiAssistantSetting $setting): array
    {
        $now = now();

        return [
            'period' => $this->meter->period($subject, $setting)->value,
            'period_started_at' => $this->meter->period($subject, $setting)->startAt($now)->toIso8601String(),
            'next_reset_at' => $this->meter->nextResetAt($subject, $setting, $now)->toIso8601String(),
        ];
    }

    /**
     * Runs the change on the settings row locked until commit, as every other save of the row.
     *
     * @param  callable(AiAssistantSetting): void  $change
     */
    private function lockedSetting(callable $change): void
    {
        DB::transaction(function () use ($change): void {
            $change(AiAssistantSetting::query()->lockForUpdate()->findOrFail($this->settings->current()->getKey()));
        });
    }

    /**
     * @return array{id: int, name: string}|null
     */
    private function person(?User $user): ?array
    {
        return $user === null ? null : ['id' => $user->id, 'name' => $user->name];
    }
}
