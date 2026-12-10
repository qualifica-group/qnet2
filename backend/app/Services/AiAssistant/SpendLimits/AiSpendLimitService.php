<?php

declare(strict_types=1);

namespace App\Services\AiAssistant\SpendLimits;

use App\Models\AiAssistantSetting;
use App\Models\AiSpendLimit;
use App\Models\BusinessFunction;
use App\Models\User;
use App\Services\AiAssistant\Costs\AiMoney;
use App\Services\AiAssistant\Costs\AiSpendMeter;
use App\Services\AiAssistant\Costs\AiSpendSubject;
use App\Services\AiAssistant\Settings\AiAssistantSettingsService;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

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
     * Every active function with its two amounts, its people and what it spent: a fixed number of queries.
     *
     * @return array<string, mixed>
     */
    public function functions(): array
    {
        $setting = $this->settings->current();
        $limits = AiSpendLimit::query()->whereNotNull('business_function_id')->with(['resetBy', 'updatedBy'])->get()->keyBy('business_function_id');
        $spent = $this->meter->spentByFunction($setting, now());
        $members = DB::table('business_function_user as m')->join('users as u', 'u.id', '=', 'm.user_id')
            ->where('u.is_active', true)->where('u.is_service_account', false)
            ->groupBy('m.business_function_id')->selectRaw('m.business_function_id as function_id, count(*) as total')->pluck('total', 'function_id');

        $items = BusinessFunction::query()->where('is_active', true)->orderBy('name')->orderBy('id')->get()
            ->map(fn (BusinessFunction $function): array => $this->functionRow($function, $limits->get($function->id), $spent[$function->id] ?? AiMoney::from('0'), (int) ($members[$function->id] ?? 0)))
            ->all();

        // The period of the functions does not depend on which function, so any subject of the kind tells it
        return $this->reading(AiSpendSubject::businessFunction(0), $setting) + ['items' => $items];
    }

    /**
     * @return array<string, mixed>
     */
    private function functionRow(BusinessFunction $function, ?AiSpendLimit $limit, string $spent, int $members): array
    {
        return [
            'id' => $function->id,
            'name' => $function->name,
            'type' => match (true) {
                $function->is_business_unit => 'business_unit',
                $function->is_business_service => 'business_service',
                default => null,
            },
            'members_count' => $members,
            'amount_usd' => $limit?->amount_usd,
            'member_amount_usd' => $limit?->member_amount_usd,
            'spent_usd' => $spent,
            'reset_at' => $limit?->reset_at?->toIso8601String(),
            'reset_by' => $this->person($limit?->resetBy),
            'updated_at' => $limit?->updated_at?->toIso8601String(),
            'updated_by' => $this->person($limit?->updatedBy),
        ];
    }

    /**
     * Saves the period and the rows sent: all or nothing. A row with no amount and no stored limit stays absent.
     *
     * @param  array{period: string, items: list<array{id: int, amount_usd: string|null, member_amount_usd: string|null}>}  $values
     * @return array<string, mixed>
     */
    public function saveFunctions(array $values, User $actor): array
    {
        $this->lockedSetting(function (AiAssistantSetting $row) use ($values, $actor): void {
            $row->fill(['spend_period_function' => $values['period']]);
            if ($row->isDirty()) {
                $row->updated_by_id = $actor->id;
                $row->save();
            }
            foreach ($values['items'] as $item) {
                $limit = AiSpendLimit::query()->firstOrNew(['business_function_id' => $item['id']]);
                $limit->fill(['amount_usd' => $item['amount_usd'], 'member_amount_usd' => $item['member_amount_usd']]);
                if ($limit->exists ? $limit->isDirty() : ($item['amount_usd'] !== null || $item['member_amount_usd'] !== null)) {
                    $limit->updated_by_id = $actor->id;
                    $limit->save();
                }
            }
        });

        return $this->functions();
    }

    /**
     * @return array<string, mixed> the row of the function after the reset
     */
    public function resetFunction(BusinessFunction $function, User $actor): array
    {
        if (! $function->is_active) {
            throw ValidationException::withMessages(['id' => __('validation.exists', ['attribute' => 'id'])]);
        }
        DB::transaction(fn () => AiSpendLimit::query()->updateOrCreate(
            ['business_function_id' => $function->id],
            ['reset_at' => now(), 'reset_by_id' => $actor->id],
        ));

        return collect($this->functions()['items'])->firstWhere('id', $function->id);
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
