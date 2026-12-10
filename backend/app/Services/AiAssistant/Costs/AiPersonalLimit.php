<?php

declare(strict_types=1);

namespace App\Services\AiAssistant\Costs;

use App\Models\AiAssistantSetting;
use App\Models\AiSpendLimit;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * The one place that says which limit a person has (spec 0458): their own, else the highest amount for each
 * person among the active functions, else the general one. An empty amount does not take part; zero does.
 * The functions are the current ones of the person, or those given (the ones photographed on a message).
 * The stop before a call and the pages of the limits and of the costs read it.
 *
 * @phpstan-type Effective array{amount_usd: string|null, source: 'own'|'function'|'default'|null, function: array{id: int, name: string}|null}
 */
class AiPersonalLimit
{
    /**
     * @param  list<int>|null  $functionIds  null: the functions the person belongs to now
     * @return Effective
     */
    public function for(int $userId, AiAssistantSetting $setting, ?array $functionIds = null): array
    {
        if ($functionIds === null) {
            return $this->forUsers([$userId], $setting)[$userId];
        }

        return $this->pick($this->own([$userId])->get($userId), $this->memberLimits()->whereIn('f.id', $functionIds)->get(), $setting->spend_cap_person_usd);
    }

    /**
     * Two queries whatever the number of people.
     *
     * @param  list<int>  $userIds
     * @return array<int, Effective>
     */
    public function forUsers(array $userIds, AiAssistantSetting $setting): array
    {
        $own = $this->own($userIds);
        $byFunction = $this->memberLimits()->join('business_function_user as m', 'm.business_function_id', '=', 'f.id')
            ->whereIn('m.user_id', $userIds)->addSelect('m.user_id')->get()->groupBy('user_id');

        $limits = [];
        foreach ($userIds as $userId) {
            $limits[$userId] = $this->pick($own->get($userId), $byFunction->get($userId), $setting->spend_cap_person_usd);
        }

        return $limits;
    }

    /**
     * @param  list<int>  $userIds
     * @return Collection<int, string>
     */
    private function own(array $userIds): Collection
    {
        return AiSpendLimit::query()->whereIn('user_id', $userIds)->whereNotNull('amount_usd')->pluck('amount_usd', 'user_id');
    }

    /**
     * The amount for each person of every active function that has one, by function id: `id`, `name`, `member_amount_usd`.
     *
     * @return Builder<AiSpendLimit>
     */
    private function memberLimits(): Builder
    {
        return AiSpendLimit::query()->join('business_functions as f', 'f.id', '=', 'ai_spend_limits.business_function_id')
            ->where('f.is_active', true)->whereNotNull('ai_spend_limits.member_amount_usd')
            ->orderBy('f.id')->select(['f.id', 'f.name', 'ai_spend_limits.member_amount_usd']);
    }

    /**
     * @param  iterable<AiSpendLimit>|null  $functions  the rows of memberLimits()
     * @return Effective
     */
    private function pick(?string $own, ?iterable $functions, ?string $default): array
    {
        if ($own !== null) {
            return $this->limit($own, 'own', null);
        }

        $best = null;
        foreach ($functions ?? [] as $function) {
            // Strictly greater: on a tie the function with the lowest id stays
            if ($best === null || AiMoney::compare(AiMoney::from($function->member_amount_usd), AiMoney::from($best->member_amount_usd)) > 0) {
                $best = $function;
            }
        }

        return match (true) {
            $best !== null => $this->limit($best->member_amount_usd, 'function', ['id' => (int) $best->id, 'name' => $best->name]),
            $default !== null => $this->limit($default, 'default', null),
            default => $this->limit(null, null, null),
        };
    }

    /**
     * @param  'own'|'function'|'default'|null  $source
     * @param  array{id: int, name: string}|null  $function
     * @return Effective
     */
    private function limit(?string $amount, ?string $source, ?array $function): array
    {
        return ['amount_usd' => $amount, 'source' => $source, 'function' => $function];
    }
}
