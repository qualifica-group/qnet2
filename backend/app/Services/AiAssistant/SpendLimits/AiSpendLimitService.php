<?php

declare(strict_types=1);

namespace App\Services\AiAssistant\SpendLimits;

use App\Enums\AiSpendPeriod;
use App\Models\AiAssistantSetting;
use App\Models\AiSpendLimit;
use App\Models\User;
use App\Services\AiAssistant\Costs\AiPersonalLimit;
use App\Services\AiAssistant\Costs\AiSpendMeter;
use App\Services\AiAssistant\Costs\AiSpendSubject;
use App\Services\AiAssistant\Settings\AiAssistantSettingsService;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * The pages of the spend limits (spec 0458): reads, saves and resets for each subject, one group of methods
 * each (company, people here, functions in `AiFunctionSpendLimitService`). The measure is the one of `AiSpendMeter`; changes reach the activity log through the
 * models, with the values before and after.
 */
class AiSpendLimitService
{
    public function __construct(
        private readonly AiAssistantSettingsService $settings,
        private readonly AiSpendMeter $meter,
        private readonly AiPersonalLimit $personal,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function company(): array
    {
        $setting = $this->settings->current()->load('spendTotalResetBy');
        $subject = AiSpendSubject::company();

        return $this->reading($this->meter->period($subject, $setting)) + [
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
     * @return array<string, mixed>
     */
    public function users(): array
    {
        $setting = $this->settings->current();
        $people = User::query()->excludingServiceAccounts()->where('is_active', true)->orderBy('name')->get();

        return $this->reading($this->meter->period(AiSpendSubject::person(0), $setting)) + [
            'default_amount_usd' => $setting->spend_cap_person_usd,
            'items' => $this->userRows($people, $setting),
        ];
    }

    /**
     * @param  array{period: string, default_amount_usd: string|null, items: list<array{id: int, amount_usd: string|null}>}  $values
     * @return array<string, mixed>
     */
    public function saveUsers(array $values, User $actor): array
    {
        $this->lockedSetting(function (AiAssistantSetting $row) use ($values, $actor): void {
            $row->fill(['spend_period_person' => $values['period'], 'spend_cap_person_usd' => $values['default_amount_usd']]);
            $row->updated_by_id = $actor->id;
            $row->save();

            foreach ($values['items'] as $item) {
                $this->saveOwnLimit($item['id'], $item['amount_usd'], $actor);
            }
        });

        return $this->users();
    }

    /**
     * Starts the spent amount of one person from zero; the others and the company do not change.
     *
     * @return array<string, mixed>
     */
    public function resetUser(User $user, User $actor): array
    {
        if (! $user->is_active || $user->is_service_account) {
            throw ValidationException::withMessages(['user' => __('validation.exists', ['attribute' => 'user'])]);
        }

        DB::transaction(function () use ($user, $actor): void {
            AiSpendLimit::query()->lockForUpdate()->firstOrNew(['user_id' => $user->id])
                ->fill(['reset_at' => now(), 'reset_by_id' => $actor->id])->save();
        });

        return $this->userRows($user->newCollection([$user]), $this->settings->current())[0];
    }

    /**
     * A person without a row and without a limit gets none; a row stays when emptied, so the reset it keeps stays true.
     */
    private function saveOwnLimit(int $userId, ?string $amount, User $actor): void
    {
        $row = AiSpendLimit::query()->lockForUpdate()->firstOrNew(['user_id' => $userId]);
        if (! $row->exists && $amount === null) {
            return;
        }

        $row->amount_usd = $amount;
        if (! $row->exists || $row->isDirty()) {
            $row->updated_by_id = $actor->id;
            $row->save();
        }
    }

    /**
     * One row for each person, in the order of $people: a constant number of queries.
     *
     * @param  EloquentCollection<int, User>  $people
     * @return list<array<string, mixed>>
     */
    private function userRows(EloquentCollection $people, AiAssistantSetting $setting): array
    {
        $ids = $people->modelKeys();
        $people->load(['businessFunctions' => fn ($query) => $query->where('business_functions.is_active', true)->orderBy('business_functions.name')]);
        $limits = AiSpendLimit::query()->whereIn('user_id', $ids)->with('resetBy:id,name', 'updatedBy:id,name')->get()->keyBy('user_id');
        $effective = $this->personal->forUsers($ids, $setting);
        $spent = $this->meter->spentByPerson($ids, $setting, now());

        return $people->map(fn (User $user): array => [
            'id' => $user->id,
            'name' => $user->name,
            'functions' => $user->businessFunctions->map(fn ($function): array => ['id' => $function->id, 'name' => $function->name])->all(),
            'amount_usd' => $limits->get($user->id)?->amount_usd,
            'effective' => $effective[$user->id],
            'spent_usd' => $spent[$user->id],
            'reset_at' => $limits->get($user->id)?->reset_at?->toIso8601String(),
            'reset_by' => $this->person($limits->get($user->id)?->resetBy),
            'updated_at' => $limits->get($user->id)?->updated_at?->toIso8601String(),
            'updated_by' => $this->person($limits->get($user->id)?->updatedBy),
        ])->all();
    }

    /**
     * What the three readings share (also for the services of the other subjects): the period of the subject, when it began and when it ends.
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
    public function person(?User $user): ?array
    {
        return $user === null ? null : ['id' => $user->id, 'name' => $user->name];
    }
}
