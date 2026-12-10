<?php

declare(strict_types=1);

namespace App\Services\AiAssistant\Costs;

use App\Models\AiAssistantSetting;
use Illuminate\Support\Facades\DB;

/**
 * The one place that says which limit a person has (spec 0458): their own, else the highest amount for each
 * person among their active functions, else the general one. An empty amount does not take part; zero does.
 * The stop before a call and the pages of the limits and of the costs read it.
 *
 * @phpstan-type Effective array{amount_usd: string|null, source: 'own'|'function'|'default'|null, function: array{id: int, name: string}|null}
 */
class AiPersonalLimit
{
    /**
     * @return Effective
     */
    public function for(int $userId, AiAssistantSetting $setting): array
    {
        return $this->forUsers([$userId], $setting)[$userId];
    }

    /**
     * Two queries whatever the number of people.
     *
     * @param  list<int>  $userIds
     * @return array<int, Effective>
     */
    public function forUsers(array $userIds, AiAssistantSetting $setting): array
    {
        $own = DB::table('ai_spend_limits')->whereIn('user_id', $userIds)->whereNotNull('amount_usd')->pluck('amount_usd', 'user_id');
        $byFunction = DB::table('business_function_user as m')
            ->join('business_functions as f', 'f.id', '=', 'm.business_function_id')
            ->join('ai_spend_limits as l', 'l.business_function_id', '=', 'f.id')
            ->where('f.is_active', true)->whereNotNull('l.member_amount_usd')->whereIn('m.user_id', $userIds)
            ->orderBy('f.id')->get(['m.user_id', 'f.id', 'f.name', 'l.member_amount_usd'])->groupBy('user_id');

        $limits = [];
        foreach ($userIds as $userId) {
            $limits[$userId] = $this->pick($own->get($userId), $byFunction->get($userId), $setting->spend_cap_person_usd);
        }

        return $limits;
    }

    /**
     * @param  iterable<object{id: int, name: string, member_amount_usd: string}>|null  $functions
     * @return Effective
     */
    private function pick(string|float|null $own, ?iterable $functions, ?string $default): array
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
    private function limit(string|float|null $amount, ?string $source, ?array $function): array
    {
        return ['amount_usd' => $amount === null ? null : number_format((float) $amount, 2, '.', ''), 'source' => $source, 'function' => $function];
    }
}
