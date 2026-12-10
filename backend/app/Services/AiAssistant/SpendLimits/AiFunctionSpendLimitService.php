<?php

declare(strict_types=1);

namespace App\Services\AiAssistant\SpendLimits;

use App\Enums\AiSpendSubjectKind;
use App\Models\AiAssistantSetting;
use App\Models\AiSpendLimit;
use App\Models\BusinessFunction;
use App\Models\User;
use App\Services\AiAssistant\Costs\AiMoney;
use App\Services\AiAssistant\Costs\AiSpendMeter;
use App\Services\AiAssistant\Settings\AiAssistantSettingsService;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * The spend limits of the business functions (spec 0458): the amount of the whole function and the amount for
 * each of its people, which the limit of a person reads (`AiPersonalLimit`). The period, the reading and the
 * lock of the settings row are the ones of `AiSpendLimitPageSupport`.
 */
class AiFunctionSpendLimitService
{
    public function __construct(
        private readonly AiAssistantSettingsService $settings,
        private readonly AiSpendMeter $meter,
        private readonly AiSpendLimitPageSupport $support,
    ) {}

    /**
     * Every active function with its two amounts, its people and what it spent: a fixed number of queries.
     *
     * @return array<string, mixed>
     */
    public function functions(): array
    {
        $setting = $this->settings->current();
        $rows = AiSpendLimit::query()->whereNotNull('business_function_id')->with('resetBy:id,name', 'updatedBy:id,name')->get()->keyBy('business_function_id');
        $spent = $this->meter->spentByFunction($setting, now());
        $items = BusinessFunction::query()->where('is_active', true)->withCount(['users as members_count' => fn ($query) => $query->activePeople()])
            ->orderBy('name')->orderBy('id')->get()
            ->map(fn (BusinessFunction $function): array => $this->row($function, $rows->get($function->id), $spent[$function->id] ?? AiMoney::from('0')))
            ->all();

        return $this->support->reading($this->meter->period(AiSpendSubjectKind::BusinessFunction, $setting)) + ['items' => $items];
    }

    /**
     * Saves the period and the rows sent: all or nothing. A row with no amount and no stored limit stays absent.
     *
     * @param  array{period: string, items: list<array{id: int, amount_usd: string|null, member_amount_usd: string|null}>}  $values
     * @return array<string, mixed>
     */
    public function save(array $values, User $actor): array
    {
        $this->support->lockedSetting(function (AiAssistantSetting $row) use ($values, $actor): void {
            $row->fill(['spend_period_function' => $values['period']]);
            if ($row->isDirty()) {
                $row->updated_by_id = $actor->id;
                $row->save();
            }
            foreach ($values['items'] as $item) {
                $limit = AiSpendLimit::query()->lockForUpdate()->firstOrNew(['business_function_id' => $item['id']]);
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
     * Starts the spent amount of one function from zero; the others and the company do not change.
     *
     * @return array<string, mixed> the row of the function after the reset
     */
    public function reset(BusinessFunction $function, User $actor): array
    {
        if (! $function->is_active) {
            throw ValidationException::withMessages(['id' => __('validation.exists', ['attribute' => 'id'])]);
        }
        DB::transaction(fn () => AiSpendLimit::query()->lockForUpdate()->firstOrNew(['business_function_id' => $function->id])
            ->fill(['reset_at' => now(), 'reset_by_id' => $actor->id])->save());

        return collect($this->functions()['items'])->firstWhere('id', $function->id);
    }

    /**
     * @return array<string, mixed>
     */
    private function row(BusinessFunction $function, ?AiSpendLimit $limit, string $spent): array
    {
        return [
            'id' => $function->id,
            'name' => $function->name,
            'type' => $function->type(),
            'members_count' => $function->members_count,
            'amount_usd' => $limit?->amount_usd,
            'member_amount_usd' => $limit?->member_amount_usd,
            'spent_usd' => $spent,
        ] + $this->support->authorship($limit);
    }
}
